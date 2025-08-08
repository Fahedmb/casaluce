<?php
namespace App\Controller;

use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class VerificationController extends AbstractController
{
    #[Route('/verify/email', name: 'app_verify_email')]
    public function verifyUserEmail(Request $request, UserRepository $userRepository, EntityManagerInterface $entityManager): Response
    {
        $code = $request->query->get('code');
        
        $user = $userRepository->findOneBy(['verificationCode' => $code]);
        
        if (!$user) {
            $this->addFlash('danger', 'Code de vérification invalide.');
            return $this->redirectToRoute('app_login');
        }
        
        $user->setIsVerified(true);
        $user->setVerificationCode(null);
        $entityManager->flush();
        
        $this->addFlash('success', 'Votre compte a été vérifié avec succès !');
        return $this->redirectToRoute('app_login');
    }
}