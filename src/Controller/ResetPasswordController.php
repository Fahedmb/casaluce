<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\ResetPasswordRequestType;
use App\Form\ResetPasswordType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class ResetPasswordController extends AbstractController
{
    #[Route('/reset-password', name: 'app_forgot_password_request')]
    public function request(Request $request, MailerInterface $mailer, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(ResetPasswordRequestType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $email = $form->get('email')->getData();
            $user = $entityManager->getRepository(User::class)->findOneBy(['email' => $email]);

            if ($user) {
                $resetToken = bin2hex(random_bytes(32));
                $user->setResetToken($resetToken);
                $user->setResetTokenExpiresAt(new \DateTime('+1 hour'));
                $entityManager->flush();

                $resetUrl = $this->generateUrl('app_reset_password', 
                    ['token' => $resetToken],
                    UrlGeneratorInterface::ABSOLUTE_URL
                );

                $email = (new Email())
                    ->from('mediounimontassar61@gmail.com')
                    ->to($user->getEmail())
                    ->subject('Réinitialisation de votre mot de passe CasaLuce')
                    ->html($this->renderView('reset_password/email.html.twig', [
                        'resetUrl' => $resetUrl,
                    ]))
                    ->text('Please enable HTML to view this email');

                try {
                    $mailer->send($email);
                    $this->addFlash('success', 'Un email de réinitialisation vous a été envoyé.');
                } catch (\Exception $e) {
                    // Log the error
                    error_log('Reset password email error: ' . $e->getMessage());
                    $this->addFlash('error', 'Une erreur est survenue lors de l\'envoi de l\'email. ' . $e->getMessage());
                    
                    // Reset the token in case of email failure
                    $user->setResetToken(null);
                    $user->setResetTokenExpiresAt(null);
                    $entityManager->flush();
                }
            } else {
                // Don't reveal whether a user account was found or not
                $this->addFlash('success', 'Un email de réinitialisation vous a été envoyé si le compte existe.');
            }

            return $this->redirectToRoute('app_login');
        }

        return $this->render('reset_password/request.html.twig', [
            'requestForm' => $form->createView(),
        ]);
    }

    #[Route('/reset-password/{token}', name: 'app_reset_password')]
    public function reset(
        Request $request, 
        string $token, 
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager
    ): Response {
        $user = $entityManager->getRepository(User::class)->findOneBy([
            'resetToken' => $token,
        ]);

        if (!$user || !$user->getResetTokenExpiresAt() || $user->getResetTokenExpiresAt() < new \DateTime()) {
            if ($user) {
                $user->setResetToken(null);
                $user->setResetTokenExpiresAt(null);
                $entityManager->flush();
            }
            $this->addFlash('danger', 'Le lien de réinitialisation est invalide ou expiré.');
            return $this->redirectToRoute('app_forgot_password_request');
        }

        $form = $this->createForm(ResetPasswordType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $user->setPassword(
                $passwordHasher->hashPassword(
                    $user,
                    $form->get('plainPassword')->getData()
                )
            );
            $user->setResetToken(null);
            $user->setResetTokenExpiresAt(null);

            $entityManager->flush();
            $this->addFlash('success', 'Votre mot de passe a été réinitialisé avec succès.');

            return $this->redirectToRoute('app_login');
        }

        return $this->render('reset_password/reset.html.twig', [
            'resetForm' => $form->createView(),
        ]);
    }
}
