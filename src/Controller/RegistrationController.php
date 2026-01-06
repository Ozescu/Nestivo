<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register')]
    public function register(Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $hasher): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_landingpage');
        }

        $data = [
            'email' => '',
            'firstName' => '',
            'lastName' => '',
            'phone' => '',
        ];

        if ($request->isMethod('POST')) {
            $data['email'] = trim((string) $request->request->get('email'));
            $data['firstName'] = trim((string) $request->request->get('firstName'));
            $data['lastName'] = trim((string) $request->request->get('lastName'));
            $data['phone'] = trim((string) $request->request->get('phone'));
            $plainPassword = (string) $request->request->get('password');

            $errors = [];
            if ($data['email'] === '') {
                $errors[] = 'Email requis.';
            }
            if ($plainPassword === '') {
                $errors[] = 'Mot de passe requis.';
            }
            if ($data['firstName'] === '') {
                $errors[] = 'Prénom requis.';
            }
            if ($data['lastName'] === '') {
                $errors[] = 'Nom requis.';
            }

            if (empty($errors)) {
                $user = new User();
                $user->setEmail($data['email']);
                $user->setFirstName($data['firstName']);
                $user->setLastName($data['lastName']);
                $user->setPhone($data['phone']);
                $user->setRoles(['ROLE_USER']);
                $user->setCreatedAT(new \DateTime());

                $hash = $hasher->hashPassword($user, $plainPassword);
                $user->setPassword($hash);

                $em->persist($user);
                $em->flush();

                $this->addFlash('success', 'Compte créé. Vous pouvez vous connecter.');
                return $this->redirectToRoute('app_login');
            }

            foreach ($errors as $error) {
                $this->addFlash('error', $error);
            }
        }

        return $this->render('security/register.html.twig', [
            'data' => $data,
        ]);
    }
}
