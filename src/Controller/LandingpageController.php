<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\RoomRepository;

final class LandingpageController extends AbstractController
{
    #[Route('/', name: 'app_landingpage')]
    #[Route('/landingpage', name: 'app_landingpage_alt')]

    public function index(RoomRepository $roomRepository): Response
    {
        $rooms = $roomRepository->findBy([], ['createdAT' => 'DESC'], 6);
        $cities = $roomRepository->findDistinctCities();

        return $this->render('landingpage/index.html.twig', [
            'rooms' => $rooms,
            'cities' => $cities,
        ]);
    }
}
