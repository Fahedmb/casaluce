<?php
namespace App\Controller;

use App\Entity\Category;
use App\Entity\Order;
use App\Entity\Product;
use App\Entity\User;
use App\Form\CategoryType;
use App\Form\ProductType;
use App\Repository\CouponRepository;
use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use App\Repository\UserRepository;
use App\Service\InvoiceGenerator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/admin')]
class AdminController extends AbstractController
{
    #[Route('/', name: 'app_admin')]
    public function index(OrderRepository $orderRepository, ProductRepository $productRepository, UserRepository $userRepository, \App\Repository\CategoryRepository $categoryRepository, CouponRepository $couponRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        // Récupérer les statistiques
        $stats = [
            'orders' => count($orderRepository->findAll()),
            'products' => count($productRepository->findAll()),
            'users' => count($userRepository->findAll()),
            'categories' => count($categoryRepository->findAll()),
            'coupons' => $couponRepository->count(['isActive' => true]),
            'revenue' => number_format($orderRepository->getTotalRevenue(), 2, ',', ' ')
        ];

        // Récupérer les 5 dernières commandes
        $recentOrders = $orderRepository->findBy([], ['createdAt' => 'DESC'], 5);


        // Récupérer les produits en stock faible (stock < 2)
        $lowStockProducts = $productRepository->findLowStockProducts(2, 5);

        // Récupérer le nombre de produits par catégorie
        $categoryCounts = $categoryRepository->getProductCountByCategory();

        return $this->render('admin/index.html.twig', [
            'stats' => $stats,
            'recentOrders' => $recentOrders,
            'lowStockProducts' => $lowStockProducts,
            'categoryCounts' => $categoryCounts,
        ]);
    }

    #[Route('/orders', name: 'app_admin_orders')]
    public function orders(OrderRepository $orderRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $orders = $orderRepository->findAll();

        return $this->render('admin/orders.html.twig', [
            'orders' => $orders,
        ]);
    }

    #[Route('/products', name: 'app_admin_products')]
    public function products(ProductRepository $productRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        return $this->render('admin/products.html.twig', [
            'products' => $productRepository->findAll()
        ]);
    }

    private function sanitizeFilename(string $filename): string
    {
        // Remove any character that is not a letter, number, dot, hyphen or underscore
        $filename = preg_replace('/[^a-zA-Z0-9._-]/', '', $filename);
        // Convert to lowercase
        $filename = strtolower($filename);
        // Replace spaces with hyphens
        $filename = str_replace(' ', '-', $filename);
        // Remove consecutive hyphens
        $filename = preg_replace('/-+/', '-', $filename);
        // Remove leading and trailing hyphens
        return trim($filename, '-');
    }

    private function handleImageUpload($form, Product $product): void
    {
        $imageFile = $form->get('imageFile')->getData();
        
        if ($imageFile) {
            $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
            $safeFilename = $this->sanitizeFilename($originalFilename);
            $newFilename = $safeFilename . '-' . uniqid() . '.' . $imageFile->guessExtension();

            try {
                $imageFile->move(
                    $this->getParameter('product_images_directory'),
                    $newFilename
                );
                
                // If there was an old image, delete it
                if ($product->getImage()) {
                    $oldImagePath = $this->getParameter('product_images_directory') . '/' . $product->getImage();
                    if (file_exists($oldImagePath)) {
                        unlink($oldImagePath);
                    }
                }
                
                $product->setImage($newFilename);
            } catch (\Exception $e) {
                $this->addFlash('error', 'Une erreur est survenue lors du téléchargement de l\'image');
            }
        }
    }

    #[Route('/products/new', name: 'app_admin_product_new')]
    public function newProduct(Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $product = new Product();
        $product->setIsActive(true); // Set default value
        $product->setCreatedAt(new \DateTimeImmutable());
        
        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->handleImageUpload($form, $product);
            
            $entityManager->persist($product);
            $entityManager->flush();

            $this->addFlash('success', 'Le produit a été créé avec succès.');
            return $this->redirectToRoute('app_admin_products');
        }

        return $this->render('admin/product_form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Nouveau produit',
            'product' => $product
        ]);
    }


    #[Route('/products/{id}/edit', name: 'app_admin_product_edit')]
    public function editProduct(Product $product, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->handleImageUpload($form, $product);
            $product->setUpdatedAt(new \DateTimeImmutable());
            $entityManager->flush();
            $this->addFlash('success', 'Le produit a été modifié avec succès.');
            return $this->redirectToRoute('app_admin_products');
        }

        return $this->render('admin/product_form.html.twig', [
            'form' => $form->createView(),
            'product' => $product,
            'title' => 'Modifier le produit'
        ]);
    }

    #[Route('/products/{id}/delete', name: 'app_admin_product_delete', methods: ['POST'])]
    public function deleteProduct(Request $request, Product $product, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        if ($this->isCsrfTokenValid('delete' . $product->getId(), $request->request->get('_token'))) {
            $entityManager->remove($product);
            $entityManager->flush();
            $this->addFlash('success', 'Le produit a été supprimé avec succès.');
        } else {
            $this->addFlash('error', 'Jeton CSRF invalide.');
        }

        return $this->redirectToRoute('app_admin_products');
    }

    #[Route('/categories/new', name: 'app_admin_category_new')]
    public function newCategory(Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        $category = new Category();
        $form = $this->createForm(CategoryType::class, $category);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $imageFile = $form->get('imageFile')->getData();
            if ($imageFile) {
                $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
                // Slugify filename (replace non-alphanum with dash, lowercase)
                $safeFilename = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $originalFilename));
                $safeFilename = trim($safeFilename, '-');
                $newFilename = $safeFilename.'-'.uniqid().'.'.$imageFile->guessExtension();
                try {
                    $imageFile->move(
                        $this->getParameter('kernel.project_dir').'/public/images/categories',
                        $newFilename
                    );
                } catch (\Exception $e) {
                    $this->addFlash('error', "Erreur lors de l'upload de l'image : ".$e->getMessage());
                }
                $category->setImage('images/categories/'.$newFilename);
            }
            $entityManager->persist($category);
            $entityManager->flush();

            $this->addFlash('success', 'La catégorie a été créée avec succès.');
            return $this->redirectToRoute('app_admin_products');
        }

        return $this->render('admin/category_form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Nouvelle catégorie'
        ]);
    }

    #[Route('/users', name: 'app_admin_users')]
    public function users(UserRepository $userRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        return $this->render('admin/users.html.twig', [
            'users' => $userRepository->findBy([], ['createdAt' => 'DESC'])
        ]);
    }

    #[Route('/users/{id}/orders', name: 'app_admin_user_orders')]
    public function userOrders(User $user, OrderRepository $orderRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        
        return $this->render('admin/user_orders.html.twig', [
            'user' => $user,
            'orders' => $orderRepository->findBy(['user' => $user], ['createdAt' => 'DESC'])
        ]);
    }

    #[Route('/users/{id}/make-admin', name: 'app_admin_user_make_admin', methods: ['POST'])]
    public function makeUserAdmin(User $user, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_SUPER_ADMIN');
        
        if (!$this->isCsrfTokenValid('make_admin_' . $user->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        if ($user->getId() !== $this->getUser()->getId()) {
            $user->setRoles(array_unique([...$user->getRoles(), 'ROLE_ADMIN']));
            $entityManager->flush();
            $this->addFlash('success', 'Les droits administrateur ont été accordés avec succès.');
        }

        return $this->redirectToRoute('app_admin_users');
    }

    #[Route('/users/{id}/remove-admin', name: 'app_admin_user_remove_admin', methods: ['POST'])]
    public function removeUserAdmin(User $user, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_SUPER_ADMIN');
        
        if (!$this->isCsrfTokenValid('remove_admin_' . $user->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        if ($user->getId() !== $this->getUser()->getId()) {
            $roles = array_diff($user->getRoles(), ['ROLE_ADMIN']);
            $user->setRoles($roles);
            $entityManager->flush();
            $this->addFlash('success', 'Les droits administrateur ont été retirés avec succès.');
        }

        return $this->redirectToRoute('app_admin_users');
    }

    #[Route('/orders/{id}/invoice', name: 'app_admin_order_invoice')]
    public function downloadInvoice(Order $order, InvoiceGenerator $invoiceGenerator): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $pdfContent = $invoiceGenerator->generateInvoice($order);

        $response = new Response($pdfContent);
        $response->headers->set('Content-Type', 'application/pdf');
        $response->headers->set('Content-Disposition', 'attachment;filename="facture-' . $order->getOrderNumber() . '.pdf"');

        return $response;
    }

    #[Route('/orders/{id}', name: 'app_admin_order_show')]
    public function orderShow(Order $order): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        return $this->render('admin/order_show.html.twig', [
            'order' => $order,
        ]);
    }

    #[Route('/orders/{id}/status', name: 'app_admin_order_status', methods: ['POST'])]
    public function updateOrderStatus(Order $order, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $status = $request->request->get('status');
        if (in_array($status, [
            Order::STATUS_PENDING,
            Order::STATUS_CONFIRMED,
            Order::STATUS_DELIVERED,
            Order::STATUS_CANCELLED
        ])) {
            $order->setStatus($status);
            $entityManager->flush();
            
            $this->addFlash('success', 'Le statut de la commande a été mis à jour.');
        }

        return $this->redirectToRoute('app_admin_orders');
    }

    #[Route('/categories', name: 'app_admin_categories')]
    public function categoriesList(EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $categories = $entityManager->getRepository(Category::class)->findAll();
        return $this->render('admin/categories.html.twig', [
            'categories' => $categories
        ]);
    }

    #[Route('/categories/{id}/edit', name: 'app_admin_category_edit')]
    public function editCategory(Category $category, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $form = $this->createForm(CategoryType::class, $category);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $imageFile = $form->get('imageFile')->getData();
            if ($imageFile) {
                $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
                // Slugify filename (replace non-alphanum with dash, lowercase)
                $safeFilename = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $originalFilename));
                $safeFilename = trim($safeFilename, '-');
                $newFilename = $safeFilename.'-'.uniqid().'.'.$imageFile->guessExtension();
                try {
                    $imageFile->move(
                        $this->getParameter('kernel.project_dir').'/public/images/categories',
                        $newFilename
                    );
                } catch (\Exception $e) {
                    $this->addFlash('error', "Erreur lors de l'upload de l'image : ".$e->getMessage());
                }
                $category->setImage('images/categories/'.$newFilename);
            }
            $entityManager->flush();
            $this->addFlash('success', 'La catégorie a été modifiée avec succès.');
            return $this->redirectToRoute('app_admin_categories');
        }
        return $this->render('admin/category_form.html.twig', [
            'form' => $form->createView(),
            'title' => 'Modifier la catégorie',
            'category' => $category
        ]);
    }

    #[Route('/categories/product-count', name: 'app_admin_category_product_count')]
    public function categoryProductCount(\App\Repository\CategoryRepository $categoryRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $categoryCounts = $categoryRepository->getProductCountByCategory();
        return $this->render('admin/category_product_count.html.twig', [
            'categoryCounts' => $categoryCounts
        ]);
    }
}