<?php

namespace App\Command;

use App\Entity\Category;
use App\Entity\Product;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:init-database',
    description: 'Initialise la base de données avec des données de test',
)]
class InitDatabaseCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $io->title('Initialisation de la base de données');

        // Créer un utilisateur admin
        $admin = new User();
        $admin->setEmail('admin@casaluce.fr');
        $admin->setFirstName('Admin');
        $admin->setLastName('CasaLuce');
        $admin->setPassword($this->passwordHasher->hashPassword($admin, 'admin123'));
        $admin->setRoles(['ROLE_ADMIN']);
        $this->entityManager->persist($admin);

        // Créer un utilisateur test
        $user = new User();
        $user->setEmail('user@casaluce.fr');
        $user->setFirstName('Utilisateur');
        $user->setLastName('Test');
        $user->setPassword($this->passwordHasher->hashPassword($user, 'user123'));
        $this->entityManager->persist($user);

        // Créer des catégories
        $categories = [
            'Vases et pots' => 'Découvrez notre sélection de vases et pots élégants',
            'Coussins et textiles' => 'Ajoutez du confort et du style à votre intérieur',
            'Cadres et miroirs' => 'Personnalisez vos murs avec nos cadres et miroirs',
            'Éclairage' => 'Illuminez votre espace avec nos lampes et suspensions',
            'Art mural' => 'Donnez du caractère à vos murs avec nos œuvres d\'art',
        ];

        $categoryEntities = [];
        foreach ($categories as $name => $description) {
            $category = new Category();
            $category->setName($name);
            $category->setDescription($description);
            $category->setSlug(strtolower(str_replace(' ', '-', $name)));
            $this->entityManager->persist($category);
            $categoryEntities[] = $category;
        }

        // Créer des produits
        $products = [
            [
                'name' => 'Vase en céramique moderne',
                'description' => 'Vase élégant en céramique avec un design moderne et épuré. Parfait pour ajouter une touche de sophistication à votre intérieur.',
                'price' => 45.00,
                'stock' => 15,
                'category' => $categoryEntities[0],
                'sku' => 'VASE-001',
                'weight' => 1.2,
                'dimensions' => '20 x 15 x 25 cm',
                'image' => '/images/products/469898624_891368146311182_2008080433781753718_n.jpg'
            ],
            [
                'name' => 'Coussin décoratif géométrique',
                'description' => 'Coussin confortable avec un motif géométrique moderne. Idéal pour rehausser votre canapé ou votre lit.',
                'price' => 29.99,
                'stock' => 25,
                'category' => $categoryEntities[1],
                'sku' => 'COUS-001',
                'weight' => 0.5,
                'dimensions' => '40 x 40 cm',
                'image' => '/images/products/471613481_903973848383945_5173457245558963881_n.jpg'
            ],
            [
                'name' => 'Cadre photo vintage',
                'description' => 'Cadre photo en bois avec finition vintage. Parfait pour exposer vos plus beaux souvenirs.',
                'price' => 35.50,
                'stock' => 10,
                'category' => $categoryEntities[2],
                'sku' => 'CADRE-001',
                'weight' => 0.8,
                'dimensions' => '30 x 25 cm',
                'image' => '/images/products/471691306_903978011716862_3639786452773767021_n.jpg'
            ],
            [
                'name' => 'Lampe de table design',
                'description' => 'Lampe de table avec un design contemporain. Éclairage doux et ambiance chaleureuse garantis.',
                'price' => 89.99,
                'stock' => 8,
                'category' => $categoryEntities[3],
                'sku' => 'LAMPE-001',
                'weight' => 2.5,
                'dimensions' => '25 x 25 x 45 cm',
                'image' => '/images/products/469898624_891368146311182_2008080433781753718_n-688a4d147ee88.jpg'
            ],
            [
                'name' => 'Tableau abstrait coloré',
                'description' => 'Tableau abstrait aux couleurs vives. Une œuvre d\'art qui apportera de la vie à votre intérieur.',
                'price' => 120.00,
                'stock' => 5,
                'category' => $categoryEntities[4],
                'sku' => 'TAB-001',
                'weight' => 1.5,
                'dimensions' => '60 x 40 cm',
                'image' => '/images/products/471613481_903973848383945_5173457245558963881_n-688a4d29e3d19.jpg'
            ],
            [
                'name' => 'Pot de fleurs suspendu',
                'description' => 'Pot de fleurs suspendu en macramé. Idéal pour créer une ambiance bohème dans votre intérieur.',
                'price' => 22.50,
                'stock' => 20,
                'category' => $categoryEntities[0],
                'sku' => 'POT-001',
                'weight' => 0.3,
                'dimensions' => '15 x 15 cm',
                'image' => '/images/products/469898624_891368146311182_2008080433781753718_n-688b864f06c00.jpg'
            ],
            [
                'name' => 'Coussin de sol ethnique',
                'description' => 'Coussin de sol avec motif ethnique. Parfait pour créer un coin détente dans votre salon.',
                'price' => 39.99,
                'stock' => 12,
                'category' => $categoryEntities[1],
                'sku' => 'COUS-002',
                'weight' => 0.8,
                'dimensions' => '50 x 50 cm',
                'image' => '/images/products/471691306_903978011716862_3639786452773767021_n-688b862faa5e9.jpg'
            ],
            [
                'name' => 'Miroir rond doré',
                'description' => 'Miroir rond avec cadre doré. Élégant et intemporel, il s\'adaptera à tous vos styles de décoration.',
                'price' => 75.00,
                'stock' => 7,
                'category' => $categoryEntities[2],
                'sku' => 'MIROIR-001',
                'weight' => 3.2,
                'dimensions' => '60 cm de diamètre',
                'image' => '/images/products/469898624_891368146311182_2008080433781753718_n.jpg'
            ],
        ];

        foreach ($products as $productData) {
            $product = new Product();
            $product->setName($productData['name']);
            $product->setDescription($productData['description']);
            $product->setPrice($productData['price']);
            $product->setStock($productData['stock']);
            $product->setCategory($productData['category']);
            $product->setSku($productData['sku']);
            $product->setWeight($productData['weight']);
            $product->setDimensions($productData['dimensions']);
            $product->setImage($productData['image'] ?? null);
            $this->entityManager->persist($product);
        }

        $this->entityManager->flush();

        $io->success('Base de données initialisée avec succès !');
        $io->note('Comptes créés :');
        $io->text('- Admin : admin@casaluce.fr / admin123');
        $io->text('- Utilisateur : user@casaluce.fr / user123');

        return Command::SUCCESS;
    }
} 