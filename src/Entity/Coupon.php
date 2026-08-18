<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\CouponRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CouponRepository::class)]
#[ORM\Table(name: 'coupon')]
#[ORM\UniqueConstraint(name: 'uniq_coupon_code', columns: ['code'])]
class Coupon
{
    public const STATUS_ACTIVE = 'ACTIVE';
    public const STATUS_USED = 'USED';
    public const STATUS_EXPIRED = 'EXPIRED';
    public const STATUS_CANCELLED = 'CANCELLED';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    #[ORM\Column(type: Types::STRING, length: 50, unique: true)]
    private string $code;

    #[ORM\ManyToOne(targetEntity: Referral::class, inversedBy: 'coupons')]
    #[ORM\JoinColumn(name: 'referral_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private ?Referral $referral = null;

    #[ORM\ManyToOne(targetEntity: Benefit::class)]
    #[ORM\JoinColumn(name: 'benefit_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private ?Benefit $benefit = null;

    #[ORM\ManyToOne(targetEntity: Employee::class)]
    #[ORM\JoinColumn(name: 'issued_by_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private ?Employee $issuedBy = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private string $discountValueApplied = '0.00';

    #[ORM\Column(type: Types::STRING, length: 20)]
    private string $status = self::STATUS_ACTIVE;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $issuedAt;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private \DateTimeInterface $expiresAt;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $usedAt = null;

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    private ?string $redeemedBy = null;

    public function __construct()
    {
        $this->issuedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function setCode(string $code): self
    {
        $this->code = $code;
        return $this;
    }

    public function getReferral(): ?Referral
    {
        return $this->referral;
    }

    public function setReferral(?Referral $referral): self
    {
        $this->referral = $referral;
        return $this;
    }

    public function getBenefit(): ?Benefit
    {
        return $this->benefit;
    }

    public function setBenefit(?Benefit $benefit): self
    {
        $this->benefit = $benefit;
        return $this;
    }

    public function getIssuedBy(): ?Employee
    {
        return $this->issuedBy;
    }

    public function setIssuedBy(?Employee $issuedBy): self
    {
        $this->issuedBy = $issuedBy;
        return $this;
    }

    public function getDiscountValueApplied(): string
    {
        return $this->discountValueApplied;
    }

    public function setDiscountValueApplied(string $discountValueApplied): self
    {
        $this->discountValueApplied = $discountValueApplied;
        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $validStatuses = [
            self::STATUS_ACTIVE,
            self::STATUS_USED,
            self::STATUS_EXPIRED,
            self::STATUS_CANCELLED,
        ];
        if (!in_array($status, $validStatuses, true)) {
            throw new \InvalidArgumentException('Invalid coupon status');
        }
        $this->status = $status;
        return $this;
    }

    public function getIssuedAt(): \DateTimeImmutable
    {
        return $this->issuedAt;
    }

    public function setIssuedAt(\DateTimeImmutable $issuedAt): self
    {
        $this->issuedAt = $issuedAt;
        return $this;
    }

    public function getExpiresAt(): \DateTimeInterface
    {
        return $this->expiresAt;
    }

    public function setExpiresAt(\DateTimeInterface $expiresAt): self
    {
        $this->expiresAt = $expiresAt;
        return $this;
    }

    public function getUsedAt(): ?\DateTimeInterface
    {
        return $this->usedAt;
    }

    public function setUsedAt(?\DateTimeInterface $usedAt): self
    {
        $this->usedAt = $usedAt;
        return $this;
    }

    public function getRedeemedBy(): ?string
    {
        return $this->redeemedBy;
    }

    public function setRedeemedBy(?string $redeemedBy): self
    {
        $this->redeemedBy = $redeemedBy;
        return $this;
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isUsed(): bool
    {
        return $this->status === self::STATUS_USED;
    }

    public function isExpired(): bool
    {
        return $this->status === self::STATUS_EXPIRED;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function canBeRedeemed(): bool
    {
        if (!$this->isActive()) {
            return false;
        }
        $now = new \DateTime();
        return $now <= $this->expiresAt;
    }

    public function __toString(): string
    {
        return $this->code;
    }
}