<?php
namespace App\Controller;

use App\Repository\RoomRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class HotelController extends AbstractController
{
    #[Route('/hotels', name: 'app_hotels_ville')]
    public function hotelsParVille(RoomRepository $roomRepository): Response
    {
        // Propose uniquement les hébergements ajoutés par l'administrateur (aucune recherche par ville)
        $rooms = $roomRepository->findBy([], ['createdAT' => 'DESC']);

        return $this->render('rooms/list.html.twig', [
            'rooms' => $rooms,
            'heading' => 'Hôtels et appartements ajoutés par l\'administrateur',
            'subheading' => 'Parcourez et réservez sans moteur de recherche.',
        ]);
    }

    #[Route('/hotel/{id}', name: 'app_hotel_detail', requirements: ['id' => '\\d+'])]
    public function detail(int $id, RoomRepository $roomRepository): Response
    {
        $room = $roomRepository->find($id);
        if (!$room) {
            throw $this->createNotFoundException('Hébergement introuvable.');
        }

        return $this->render('rooms/show.html.twig', [
            'room' => $room,
        ]);
    }

    #[Route('/reservation/{id}', name: 'app_reservation', requirements: ['id' => '\\d+'])]
    public function reservation(int $id): Response
    {
        // Centralise la logique de réservation sur le contrôleur dédié
        return $this->redirectToRoute('reservation_new', ['roomId' => $id]);
    }
}