<?php

namespace App\Controller;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Repository\CartRepository;
use App\Repository\OrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

#[Route('/order')]
class OrderController extends AbstractController
{
    private $mailer;
    private $logger;

    public function __construct(MailerInterface $mailer)
    {
        $this->mailer = $mailer;
        // Initialize a log file specifically for order emails
        $this->logger = fopen(__DIR__ . '/../../var/log/order_emails.log', 'a');
    }

    private function logMessage($message)
    {
        $timestamp = date('Y-m-d H:i:s');
        fwrite($this->logger, "[$timestamp] $message\n");
        error_log($message);
    }
    #[Route('/', name: 'app_order_index')]
    public function index(OrderRepository $orderRepository, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        $orders = $orderRepository->findByUser($user->getId());

        foreach ($orders as $order) {
            $order->calculateTotal(); // Assure total à jour
        }
        $entityManager->flush();

        return $this->render('order/index.html.twig', [
            'orders' => $orders,
        ]);
    }

    #[Route('/checkout', name: 'app_order_checkout')]
    public function checkout(
        Request $request, 
        CartRepository $cartRepository, 
        EntityManagerInterface $entityManager
    ): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        $cart = $cartRepository->findByUser($user->getId());
        if (!$cart || $cart->isEmpty()) {
            $this->addFlash('error', 'Votre panier est vide !');
            return $this->redirectToRoute('app_cart');
        }

        if ($request->isMethod('POST')) {
            $order = new Order();
            $order->setUser($user);
            $order->setOrderNumber('CMD-' . date('Ymd') . '-' . uniqid());
            $order->setStatus('pending');
            $order->setShippingAddress($request->request->get('shippingAddress'));
            $order->setBillingAddress($request->request->get('shippingAddress'));
            $order->setPaymentMethod($request->request->get('paymentMethod'));
            $order->setNotes($request->request->get('notes'));

            // Transférer le coupon du panier à la commande si présent
            if ($cart->getCoupon()) {
                $order->setCoupon($cart->getCoupon());
            }

            foreach ($cart->getCartItems() as $cartItem) {
                $orderItem = new OrderItem();
                $orderItem->setOrderRef($order);
                $orderItem->setProduct($cartItem->getProduct());
                $orderItem->setQuantity($cartItem->getQuantity());
                $orderItem->setUnitPrice($cartItem->getProduct()->getCurrentPrice()); // Utilise le prix promotionnel si disponible
                $orderItem->calculateSubtotal();

                $entityManager->persist($orderItem);
                $order->addOrderItem($orderItem);
            }

            $order->calculateTotal();
            $entityManager->persist($order);
            
            // Clear cart items
            foreach ($cart->getCartItems()->toArray() as $cartItem) {
                $entityManager->remove($cartItem);
            }
            $cart->clear();
            
            $entityManager->flush();
            
            // Prepare and send confirmation email
            try {
                $this->logMessage("=== Starting new order confirmation email process ===");
                $this->logMessage("Order details:");
                $this->logMessage("- Order ID: " . $order->getId());
                $this->logMessage("- Order Number: " . $order->getOrderNumber());
                $this->logMessage("- Customer Email: " . $user->getEmail());
                $this->logMessage("- Total Amount: " . $order->getTotalAmount());
                $this->logMessage("- Items Count: " . count($order->getOrderItems()));
                
                // First test if we can render the template
                try {
                    $this->logMessage("Attempting to render email template...");
                    $emailContent = $this->renderView('emails/order_confirmation.html.twig', [
                        'order' => $order,
                        'app' => ['debug' => true] // Enable debug output in template
                    ]);
                    $this->logMessage("Email template rendered successfully (" . strlen($emailContent) . " bytes)");
                } catch (\Exception $e) {
                    $this->logMessage("Template rendering error: " . $e->getMessage());
                    throw $e;
                }

                // Create email object with debug info
                $this->logMessage("Creating email object...");
                $email = (new Email())
                    ->from('mediounimontassar61@gmail.com')
                    ->to($user->getEmail())
                    ->subject('Confirmation de votre commande CasaLuce #' . $order->getOrderNumber())
                    ->html($emailContent)
                    ->text('Votre commande CasaLuce #' . $order->getOrderNumber() . ' a été confirmée.');

                // Add debug headers
                $email->getHeaders()
                    ->addTextHeader('X-Transport', 'smtp')
                    ->addTextHeader('X-Debug-Send', 'true')
                    ->addTextHeader('X-Order-ID', (string)$order->getId())
                    ->addTextHeader('X-Order-Number', $order->getOrderNumber())
                    ->addTextHeader('X-Customer-Email', $user->getEmail());

                $this->logMessage("Attempting to send email via SMTP...");
                $this->logMessage("Mailer DSN: " . $_ENV['MAILER_DSN']);

                // Send the email
                $this->mailer->send($email);
                
                $this->logMessage("Order confirmation email sent successfully!");
                $this->addFlash('success', 'Commande confirmée ! Un email de confirmation vous a été envoyé.');
            } catch (\Exception $e) {
                $this->logMessage("ERROR sending order confirmation email:");
                $this->logMessage("Error type: " . get_class($e));
                $this->logMessage("Error message: " . $e->getMessage());
                $this->logMessage("Error trace: " . $e->getTraceAsString());
                $this->logMessage("=== End of error report ===");
                
                // Add a flash message but still allow the order to complete
                $this->addFlash('warning', 'Commande confirmée, mais l\'email de confirmation n\'a pas pu être envoyé.');
            }
            
           
        }

        return $this->render('order/checkout.html.twig', [
            'cart' => $cart,
        ]);
    }

    #[Route('/{id}', name: 'app_order_show', methods: ['GET'])]
    public function show(Order $order): Response
    {
        $user = $this->getUser();
        if ($order->getUser() !== $user && !$user->isAdmin()) {
            throw $this->createAccessDeniedException('Vous n\'avez pas accès à cette commande.');
        }

        return $this->render('order/show.html.twig', [
            'order' => $order,
        ]);
    }

    #[Route('/{id}/cancel', name: 'app_order_cancel', methods: ['POST'])]
    public function cancel(Order $order, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if ($order->getUser() !== $user && !$user->isAdmin()) {
            throw $this->createAccessDeniedException('Vous n\'avez pas accès à cette commande.');
        }

        if ($order->getStatus() !== Order::STATUS_PENDING) {
            $this->addFlash('error', 'Seules les commandes en attente peuvent être annulées.');
            return $this->redirectToRoute('app_order_index');
        }

        $order->setStatus(Order::STATUS_CANCELLED);
        $entityManager->flush();

        $this->addFlash('success', 'La commande a été annulée avec succès.');
        return $this->redirectToRoute('app_order_index');
    }

    public function __destruct()
    {
        if ($this->logger) {
            fclose($this->logger);
        }
    }
}
