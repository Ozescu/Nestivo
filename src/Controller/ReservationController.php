<?php

namespace App\Controller;

use App\Entity\Reservation;
use App\Entity\User;
use App\Repository\ReservationRepository;
use App\Repository\RoomRepository;
use App\Service\ReservationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class ReservationController extends AbstractController
{
    #[Route('/reserve/{roomId}', name: 'reservation_new')]
    #[IsGranted('ROLE_USER')]
    public function new(
        int $roomId,
        Request $request,
        RoomRepository $roomRepository,
        ReservationService $reservationService,
        EntityManagerInterface $em,
        ReservationRepository $reservationRepository
    ): Response {
        $room = $roomRepository->find($roomId);
        if (!$room) {
            throw $this->createNotFoundException('Chambre introuvable.');
        }

        if ($request->isMethod('POST')) {
            $start = new \DateTime($request->request->get('startDate'));
            $end = new \DateTime($request->request->get('endDate'));

            if ($start >= $end) {
                $this->addFlash('error', 'La date de départ doit être postérieure à la date d\'arrivée.');
                return $this->redirectToRoute('reservation_new', ['roomId' => $roomId]);
            }

            if (!$reservationService->isAvailable($room, $start, $end)) {
                $this->addFlash('error', 'La chambre n\'est pas disponible pour ces dates.');
                return $this->redirectToRoute('rooms_show', ['id' => $roomId]);
            }

            $reservation = new Reservation();
            $reservation->setRoom($room);
            $reservation->setStartDate($start);
            $reservation->setEndDate($end);
            $reservation->setTotalPrice($reservationService->calculateTotal($room, $start, $end));
            $reservation->setStatus('pending');
            $reservation->setCreatedAT(new \DateTime());

            $user = $this->getUser();
            if ($user instanceof User) {
                $reservation->setUser($user);
            }

            $em->persist($reservation);
            $em->flush();

            $this->addFlash('success', 'Réservation enregistrée.');
            return $this->redirectToRoute('rooms_show', ['id' => $roomId]);
        }

        return $this->render('reservation/new.html.twig', [
            'room' => $room,
        ]);
    }

    #[Route('/reservation/{id}/cancel', name: 'reservation_cancel', requirements: ['id' => '\\d+'])]
    #[IsGranted('ROLE_USER')]
    public function cancel(int $id, ReservationRepository $reservationRepository, EntityManagerInterface $em): Response
    {
        $reservation = $reservationRepository->find($id);
        if (!$reservation) {
            throw $this->createNotFoundException('Réservation introuvable.');
        }

        $user = $this->getUser();
        $isOwner = $user instanceof User && $reservation->getUser() instanceof User && $reservation->getUser()->getId() === $user->getId();

        if (!$isOwner && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException('Vous ne pouvez annuler que vos réservations.');
        }

        $reservation->setStatus('cancelled');
        $em->persist($reservation);
        $em->flush();

        $this->addFlash('success', 'Réservation annulée.');

        return $this->redirectToRoute('rooms_list');
    }

    #[Route('/mes-reservations', name: 'reservation_mine')]
    #[IsGranted('ROLE_USER')]
    public function mine(ReservationRepository $reservationRepository): Response
    {
        $user = $this->getUser();
        $reservations = $reservationRepository->findBy(['user' => $user], ['createdAT' => 'DESC']);

        return $this->render('reservation/mine.html.twig', [
            'reservations' => $reservations,
        ]);
    }

    #[Route('/admin/reservations', name: 'reservation_admin')]
    #[IsGranted('ROLE_ADMIN')]
    public function adminList(ReservationRepository $reservationRepository): Response
    {
        $reservations = $reservationRepository->findBy([], ['createdAT' => 'DESC']);

        return $this->render('reservation/admin.html.twig', [
            'reservations' => $reservations,
        ]);
    }

    #[Route('/admin/reservation/{id}/status', name: 'reservation_status', requirements: ['id' => '\\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function updateStatus(int $id, Request $request, ReservationRepository $reservationRepository, EntityManagerInterface $em): Response
    {
        $reservation = $reservationRepository->find($id);
        if (!$reservation) {
            throw $this->createNotFoundException('Réservation introuvable.');
        }

        $status = (string) $request->request->get('status');
        if (!in_array($status, ['confirmed', 'cancelled'], true)) {
            $this->addFlash('error', 'Statut invalide.');
            return $this->redirectToRoute('reservation_admin');
        }

        $reservation->setStatus($status);
        $em->persist($reservation);
        $em->flush();

        $message = $status === 'confirmed' ? 'Réservation confirmée.' : 'Réservation annulée.';
        $this->addFlash('success', $message);

        return $this->redirectToRoute('reservation_admin');
    }
}
