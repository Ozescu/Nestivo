<?php

namespace App\Controller;

use App\Entity\Room;
use App\Repository\RoomRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class RoomController extends AbstractController
{
    #[Route('/rooms', name: 'rooms_list')]
    public function index(Request $request, RoomRepository $roomRepository): Response
    {
        $city = $request->query->get('city');
        $sort = $request->query->get('sort', 'newest');

        $rooms = $roomRepository->findWithFilters($city ? trim((string) $city) : null, $sort);
        $cities = $roomRepository->findDistinctCities();

        return $this->render('rooms/list.html.twig', [
            'rooms' => $rooms,
            'heading' => 'Hébergements disponibles',
            'subheading' => 'Ajoutés et gérés par l\'administrateur.',
            'cities' => $cities,
            'currentCity' => $city,
            'currentSort' => $sort,
        ]);
    }

    #[Route('/admin/rooms/new', name: 'rooms_new')]
    #[IsGranted('ROLE_ADMIN')]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $room = new Room();

        if ($request->isMethod('POST')) {
            $room->setName(trim((string) $request->request->get('name')));
            $room->setDescription(trim((string) $request->request->get('description')));
            $room->setCity(trim((string) $request->request->get('city')));
            $room->setType(trim((string) $request->request->get('type')) ?: 'Maison');
            $room->setPrice((float) $request->request->get('price'));
            $room->setCapacity((int) $request->request->get('capacity'));
            $room->setStatus((string) $request->request->get('status', 'available'));
            $room->setCreatedAT(new \DateTime());

            // Handle file upload
            $imageFile = $request->files->get('image');
            if ($imageFile instanceof UploadedFile) {
                $errors = $this->validateImageFile($imageFile);
                if (!empty($errors)) {
                    foreach ($errors as $message) {
                        $this->addFlash('error', $message);
                    }
                    return $this->render('rooms/new.html.twig', ['room' => $room]);
                }

                $filename = $this->saveImageFile($imageFile);
                $room->setImagePath($filename);
            }

            $errors = [];
            if ($room->getName() === '') {
                $errors[] = 'Le nom est obligatoire.';
            }
            if ($room->getDescription() === '') {
                $errors[] = 'La description est obligatoire.';
            }
            if ($room->getCity() === '') {
                $errors[] = 'La ville est obligatoire.';
            }
            if ($room->getPrice() <= 0) {
                $errors[] = 'Le prix doit être supérieur à 0.';
            }
            if ($room->getCapacity() <= 0) {
                $errors[] = 'La capacité doit être au moins de 1 personne.';
            }

            if (empty($errors)) {
                $em->persist($room);
                $em->flush();

                $this->addFlash('success', 'Hébergement ajouté avec succès.');
                return $this->redirectToRoute('rooms_list');
            }

            foreach ($errors as $message) {
                $this->addFlash('error', $message);
            }
        }

        return $this->render('rooms/new.html.twig', [
            'room' => $room,
        ]);
    }

    private function validateImageFile(UploadedFile $file): array
    {
        $errors = [];
        $maxSize = 5 * 1024 * 1024; // 5MB
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

        if ($file->getSize() > $maxSize) {
            $errors[] = 'Le fichier image ne doit pas dépasser 5 MB.';
        }

        if (!in_array($file->getMimeType(), $allowedMimes, true)) {
            $errors[] = 'Le format de l\'image doit être JPEG, PNG, WebP ou GIF.';
        }

        return $errors;
    }

    private function saveImageFile(UploadedFile $file): string
    {
        $imagesDir = $this->getParameter('kernel.project_dir') . '/public/images';
        
        if (!is_dir($imagesDir)) {
            mkdir($imagesDir, 0755, true);
        }

        $originalFilename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $filename = $originalFilename . '-' . uniqid() . '.' . $file->guessExtension();

        $file->move($imagesDir, $filename);

        return $filename;
    }

    #[Route('/rooms/{id}', name: 'rooms_show', requirements: ['id' => '\\d+'])]
    public function show(int $id, RoomRepository $roomRepository): Response
    {
        $room = $roomRepository->find($id);

        if (!$room) {
            throw $this->createNotFoundException('Chambre introuvable.');
        }

        return $this->render('rooms/show.html.twig', [
            'room' => $room,
        ]);
    }
}
