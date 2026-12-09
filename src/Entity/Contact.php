<?php

namespace App\Entity;

use App\Repository\ContactRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ContactRepository::class)]
#[ORM\Table(name: 'contact')]
#[ORM\Index(name: 'idx_contact_email_date_of_creation', columns: ['email', 'date_of_creation'])]
#[ORM\HasLifecycleCallbacks]
class Contact
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $dateOfCreation = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $dateOfUpdate = null;

    #[ORM\Column(type: Types::STRING, length: 255)]
    private string $email;

    #[ORM\Column(type: Types::STRING, length: 50)]
    private string $object;

    #[ORM\Column(type: Types::TEXT)]
    private string $content;

    public function __construct(string $email, string $object, string $content)
    {
        $this->email = $email;
        $this->object = $object;
        $this->content = $content;
    }

    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $now = new \DateTimeImmutable();
        $this->dateOfCreation = $now;
        $this->dateOfUpdate = $now;
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->dateOfUpdate = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDateOfCreation(): ?\DateTimeImmutable
    {
        return $this->dateOfCreation;
    }

    public function getDateOfUpdate(): ?\DateTimeImmutable
    {
        return $this->dateOfUpdate;
    }

    public function setDateOfUpdate(\DateTimeImmutable $dateOfUpdate): static
    {
        $this->dateOfUpdate = $dateOfUpdate;

        return $this;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    public function getObject(): string
    {
        return $this->object;
    }

    public function setObject(string $object): static
    {
        $this->object = $object;

        return $this;
    }

    public function getContent(): string
    {
        return $this->content;
    }

    public function setContent(string $content): static
    {
        $this->content = $content;

        return $this;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'dateOfCreation' => $this->dateOfCreation?->format(\DateTimeInterface::ATOM),
            'dateOfUpdate' => $this->dateOfUpdate?->format(\DateTimeInterface::ATOM),
            'email' => $this->email,
            'object' => $this->object,
            'content' => $this->content,
        ];
    }
}
