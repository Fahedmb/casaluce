<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Mailer\MailerInterface;

class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register')]
    public function register(Request $request, UserPasswordHasherInterface $userPasswordHasher, EntityManagerInterface $entityManager, MailerInterface $mailer): Response
    {
        $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Generate verification code
            $verificationCode = bin2hex(random_bytes(16));
            $user->setVerificationCode($verificationCode);
            $user->setIsVerified(false);

            // encode the plain password
            $user->setPassword(
                $userPasswordHasher->hashPassword(
                    $user,
                    $form->get('plainPassword')->getData()
                )
            );

            $entityManager->persist($user);
            $entityManager->flush();

            // Send verification email
            $email = (new Email())
                ->from('mediounimontassar61@gmail.com')
                ->to($user->getEmail())
                ->subject('Vérifiez votre compte CasaLuce')
                ->html($this->renderView('registration/confirmation_email.html.twig', [
                    'verifyUrl' => $this->generateUrl('app_verify_email', 
                        ['code' => $verificationCode],
                        UrlGeneratorInterface::ABSOLUTE_URL
                    )
                ]))
                ->text('Please enable HTML to view this email');

            try {
                error_log('Attempting to send verification email to: ' . $user->getEmail());
                error_log('Using MAILER_DSN: ' . $_ENV['MAILER_DSN']);
                
                $email->getHeaders()->addTextHeader('X-Transport', 'smtp');
                
                $mailer->send($email);
                
                error_log('Verification email sent successfully to: ' . $user->getEmail());
                $this->addFlash('success', 'Un email de vérification vous a été envoyé.');
            } catch (\Exception $e) {
                error_log('Error sending verification email: ' . $e->getMessage());
                error_log('Error trace: ' . $e->getTraceAsString());
                $this->addFlash('error', 'Erreur lors de l\'envoi de l\'email. Veuillez contacter l\'administrateur.');
            }

            
            return $this->redirectToRoute('app_login');
        }

        return $this->render('registration/register.html.twig', [
            'registrationForm' => $form->createView(),
        ]);
    }
}