<?php

namespace App\Entity;

use App\Repository\ProductRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProductRepository::class)]
class Product
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column]
    private ?float $price = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $image = null;

    #[ORM\Column]
    private ?int $stock = null;

    #[ORM\Column]
    private ?bool $isActive = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\ManyToOne(inversedBy: 'products')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Category $category = null;

    #[ORM\OneToMany(mappedBy: 'product', targetEntity: OrderItem::class)]
    private Collection $orderItems;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $sku = null;

    #[ORM\Column(nullable: true)]
    private ?float $weight = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $dimensions = null;

    #[ORM\Column(nullable: true)]
    private ?float $promotionalPrice = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $promotionStartDate = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $promotionEndDate = null;

    public function __construct()
    {
        $this->orderItems = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->isActive = true;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getPrice(): ?float
    {
        return $this->price;
    }

    public function setPrice(float $price): static
    {
        $this->price = $price;

        return $this;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(?string $image): static
    {
        $this->image = $image;

        return $this;
    }

    public function getStock(): ?int
    {
        return $this->stock;
    }

    public function setStock(int $stock): static
    {
        $this->stock = $stock;

        return $this;
    }

    public function isIsActive(): ?bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): static
    {
        $this->isActive = $isActive;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    public function getCategory(): ?Category
    {
        return $this->category;
    }

    public function setCategory(?Category $category): static
    {
        $this->category = $category;

        return $this;
    }

    /**
     * @return Collection<int, OrderItem>
     */
    public function getOrderItems(): Collection
    {
        return $this->orderItems;
    }

    public function addOrderItem(OrderItem $orderItem): static
    {
        if (!$this->orderItems->contains($orderItem)) {
            $this->orderItems->add($orderItem);
            $orderItem->setProduct($this);
        }

        return $this;
    }

    public function removeOrderItem(OrderItem $orderItem): static
    {
        if ($this->orderItems->removeElement($orderItem)) {
            // set the owning side to null (unless already changed)
            if ($orderItem->getProduct() === $this) {
                $orderItem->setProduct(null);
            }
        }

        return $this;
    }

    public function getSku(): ?string
    {
        return $this->sku;
    }

    public function setSku(?string $sku): static
    {
        $this->sku = $sku;

        return $this;
    }

    public function getWeight(): ?float
    {
        return $this->weight;
    }

    public function setWeight(?float $weight): static
    {
        $this->weight = $weight;

        return $this;
    }

    public function getDimensions(): ?string
    {
        return $this->dimensions;
    }

    public function setDimensions(?string $dimensions): static
    {
        $this->dimensions = $dimensions;

        return $this;
    }

    public function isInStock(): bool
    {
        return $this->stock > 0;
    }

    public function getFormattedPrice(): string
    {
        $price = $this->getCurrentPrice();
        return number_format($price, 2, ',', ' ') . ' TND';
    }

    public function getPromotionalPrice(): ?float
    {
        return $this->promotionalPrice;
    }

    public function setPromotionalPrice(?float $promotionalPrice): static
    {
        $this->promotionalPrice = $promotionalPrice;
        return $this;
    }

    public function getPromotionStartDate(): ?\DateTimeInterface
    {
        return $this->promotionStartDate;
    }

    public function setPromotionStartDate(?\DateTimeInterface $promotionStartDate): static
    {
        $this->promotionStartDate = $promotionStartDate;
        return $this;
    }

    public function getPromotionEndDate(): ?\DateTimeInterface
    {
        return $this->promotionEndDate;
    }

    public function setPromotionEndDate(?\DateTimeInterface $promotionEndDate): static
    {
        $this->promotionEndDate = $promotionEndDate;
        return $this;
    }

    public function isOnPromotion(): bool
    {
        if ($this->promotionalPrice === null) {
            return false;
        }

        $now = new \DateTime();
        
        // Si les dates ne sont pas définies, la promotion est toujours active
        if ($this->promotionStartDate === null && $this->promotionEndDate === null) {
            return true;
        }

        // Vérifier si nous sommes dans la période de promotion
        if ($this->promotionStartDate && $this->promotionEndDate) {
            return $now >= $this->promotionStartDate && $now <= $this->promotionEndDate;
        }

        // Si seulement la date de début est définie
        if ($this->promotionStartDate) {
            return $now >= $this->promotionStartDate;
        }

        // Si seulement la date de fin est définie
        if ($this->promotionEndDate) {
            return $now <= $this->promotionEndDate;
        }

        return false;
    }

    public function getCurrentPrice(): float
    {
        if ($this->isOnPromotion()) {
            return $this->promotionalPrice;
        }
        return $this->price;
    }

    public function getDiscountPercentage(): ?int
    {
        if (!$this->isOnPromotion() || $this->price <= 0) {
            return null;
        }

        $discount = (($this->price - $this->promotionalPrice) / $this->price) * 100;
        return (int) round($discount);
    }

    public function getOriginalFormattedPrice(): string
    {
        return number_format($this->price, 2, ',', ' ') . ' TND';
    }
} 