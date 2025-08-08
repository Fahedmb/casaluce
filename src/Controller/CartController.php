<?php

namespace App\Controller;

use App\Entity\Cart;
use App\Entity\CartItem;
use App\Entity\Product;
use App\Repository\CartItemRepository;
use App\Repository\CartRepository;
use App\Repository\CouponRepository;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/cart')]
class CartController extends AbstractController
{
    #[Route('/', name: 'app_cart')]
    public function index(CartRepository $cartRepository, Request $request): Response
    {
        $user = $this->getUser();
        $cart = null;
        // Use session from injected request
        $session = $request->getSession();
        if ($user) {
            $cart = $cartRepository->findByUser($user->getId());
        } else if ($session) {
            $sessionId = $session->getId();
            $cart = $cartRepository->findBySessionId($sessionId);
        }

        if (!$cart) {
            $cart = new Cart();
            if ($user) {
                $cart->setUser($user);
            } else if ($session) {
                $cart->setSessionId($session->getId());
            }
        }

        return $this->render('cart/index.html.twig', [
            'cart' => $cart,
        ]);
    }

    #[Route('/add/{id}', name: 'app_cart_add', methods: ['POST'])]
    public function add(Product $product, Request $request, CartRepository $cartRepository, CartItemRepository $cartItemRepository, EntityManagerInterface $entityManager): Response
    {
        $quantity = (int) $request->request->get('quantity', 1);
        $user = $this->getUser();
        $session = $request->getSession();

        // Trouver ou créer le panier
        if ($user) {
            $cart = $cartRepository->findByUser($user->getId());
        } else if ($session) {
            $sessionId = $session->getId();
            $cart = $cartRepository->findBySessionId($sessionId);
        }

        if (!$cart) {
            $cart = new Cart();
            if ($user) {
                $cart->setUser($user);
            } else if ($session) {
                $cart->setSessionId($session->getId());
            }
            $entityManager->persist($cart);
            $entityManager->flush(); // Persister immédiatement pour avoir l'ID
        }

        // Vérifier si le produit est déjà dans le panier
        if ($cart->getId() === null) {
            throw new \RuntimeException('Le panier doit avoir un ID valide');
        }
        $cartItem = $cartItemRepository->findByCartAndProduct($cart->getId(), $product->getId());

        if ($cartItem) {
            $cartItem->incrementQuantity($quantity);
        } else {
            $cartItem = new CartItem();
            $cartItem->setCart($cart);
            $cartItem->setProduct($product);
            $cartItem->setQuantity($quantity);
            $entityManager->persist($cartItem);
        }

        $entityManager->flush();

        $this->addFlash('success', 'Produit ajouté au panier !');

        return $this->redirectToRoute('app_cart');
    }

    #[Route('/update/{id}', name: 'app_cart_update', methods: ['POST'])]
    public function update(CartItem $cartItem, Request $request, EntityManagerInterface $entityManager): Response
    {
        $quantity = (int) $request->request->get('quantity', 1);

        if ($quantity <= 0) {
            $entityManager->remove($cartItem);
        } else {
            $cartItem->setQuantity($quantity);
        }

        $entityManager->flush();

        $this->addFlash('success', 'Panier mis à jour !');

        return $this->redirectToRoute('app_cart');
    }

    #[Route('/remove/{id}', name: 'app_cart_remove', methods: ['POST'])]
    public function remove(CartItem $cartItem, EntityManagerInterface $entityManager): Response
    {
        $entityManager->remove($cartItem);
        $entityManager->flush();

        $this->addFlash('success', 'Produit retiré du panier !');

        return $this->redirectToRoute('app_cart');
    }

    #[Route('/clear', name: 'app_cart_clear', methods: ['POST'])]
    public function clear(CartRepository $cartRepository, EntityManagerInterface $entityManager, Request $request): Response
    {
        $user = $this->getUser();
        $session = $request->getSession();
        if ($user) {
            $cart = $cartRepository->findByUser($user->getId());
        } else if ($session) {
            $sessionId = $session->getId();
            $cart = $cartRepository->findBySessionId($sessionId);
        }

        if ($cart) {
            $cart->clear();
            $entityManager->flush();
        }

        $this->addFlash('success', 'Panier vidé !');

        return $this->redirectToRoute('app_cart');
    }

    #[Route('/apply-coupon', name: 'app_cart_apply_coupon', methods: ['POST'])]
    public function applyCoupon(Request $request, CartRepository $cartRepository, CouponRepository $couponRepository, EntityManagerInterface $entityManager): Response
    {
        $code = $request->request->get('coupon_code');
        if (!$code) {
            $this->addFlash('error', 'Veuillez entrer un code de coupon.');
            return $this->redirectToRoute('app_cart');
        }

        $user = $this->getUser();
        $session = $request->getSession();
        
        // Trouver le panier
        if ($user) {
            $cart = $cartRepository->findByUser($user->getId());
        } else if ($session) {
            $cart = $cartRepository->findBySessionId($session->getId());
        }

        if (!$cart) {
            $this->addFlash('error', 'Panier introuvable.');
            return $this->redirectToRoute('app_cart');
        }

        // Vérifier le coupon
        $coupon = $couponRepository->findByCode($code);
        if (!$coupon) {
            $this->addFlash('error', 'Code coupon invalide.');
            return $this->redirectToRoute('app_cart');
        }

        $now = new \DateTime();
        if ($now < $coupon->getValidFrom() || $now > $coupon->getValidUntil()) {
            $this->addFlash('error', 'Ce coupon n\'est pas valide à cette date.');
            return $this->redirectToRoute('app_cart');
        }

        if (!$coupon->isActive()) {
            $this->addFlash('error', 'Ce coupon n\'est plus actif.');
            return $this->redirectToRoute('app_cart');
        }

        if ($coupon->getMinimumPurchase() && $cart->getSubtotal() < $coupon->getMinimumPurchase()) {
            $this->addFlash('error', sprintf('Ce coupon nécessite un montant minimum d\'achat de %.2f TND.', $coupon->getMinimumPurchase()));
            return $this->redirectToRoute('app_cart');
        }

        // Appliquer le coupon
        $cart->setCoupon($coupon);
        $entityManager->flush();

        $this->addFlash('success', 'Coupon appliqué avec succès !');
        return $this->redirectToRoute('app_cart');
    }
} 