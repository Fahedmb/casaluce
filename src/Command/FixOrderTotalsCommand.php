<?php

namespace App\Command;

use App\Entity\Order;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:fix-order-totals',
    description: 'Corrige les totaux des commandes existantes',
)]
class FixOrderTotalsCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $io->title('Correction des totaux des commandes');

        $orderRepository = $this->entityManager->getRepository(Order::class);
        $orders = $orderRepository->findAll();

        $fixedCount = 0;
        foreach ($orders as $order) {
            $oldTotal = $order->getTotalAmount();
            $order->calculateTotal();
            $newTotal = $order->getTotalAmount();

            if ($oldTotal !== $newTotal) {
                $io->text(sprintf(
                    'Commande %s : %s → %s',
                    $order->getOrderNumber(),
                    number_format($oldTotal ?? 0, 2, ',', ' ') . ' €',
                    number_format($newTotal, 2, ',', ' ') . ' €'
                ));
                $fixedCount++;
            }
        }

        $this->entityManager->flush();

        $io->success(sprintf('%d commandes corrigées !', $fixedCount));

        return Command::SUCCESS;
    }
} 