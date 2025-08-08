<?php

namespace App\Controller;

use App\Entity\Product;
use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/shop')]
class ProductController extends AbstractController
{
    #[Route('/', name: 'app_shop')]
    public function index(Request $request, ProductRepository $productRepository, CategoryRepository $categoryRepository): Response
    {
        $search = $request->query->get('search');
        $categoryId = $request->query->get('category');
        $page = max(1, (int)$request->query->get('page', 1));
        $limit = 20;
        $offset = ($page - 1) * $limit;

        if ($search) {
            $allProducts = $productRepository->searchProducts($search);
        } elseif ($categoryId) {
            $allProducts = $productRepository->findByCategory($categoryId);
        } else {
            $allProducts = $productRepository->findActiveProductsMeubleJardinFirst();
        }

        $totalProducts = count($allProducts);
        $products = array_slice($allProducts, $offset, $limit);
        $totalPages = (int) ceil($totalProducts / $limit);

        $categories = $categoryRepository->findActiveCategories();

        return $this->render('product/index.html.twig', [
            'products' => $products,
            'categories' => $categories,
            'search' => $search,
            'selected_category' => $categoryId,
            'page' => $page,
            'totalPages' => $totalPages,
            'totalProducts' => $totalProducts,
        ]);
    }

    #[Route('/{id}', name: 'app_product_show', methods: ['GET'])]
    public function show(Product $product): Response
    {
        return $this->render('product/show.html.twig', [
            'product' => $product,
        ]);
    }
} 