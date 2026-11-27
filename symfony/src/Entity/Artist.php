<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Sonata\SonataMediaMedia;
use App\Repository\ArtistRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ArtistRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[ORM\Cache(usage: 'NONSTRICT_READ_WRITE', region: 'member')]
class Artist implements \Stringable
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    #[ORM\Column(type: Types::STRING, length: 190)]
    private string $name = '';

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    private ?string $genre = null;

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    private ?string $type = null;

    #[Assert\NotBlank(message: 'artist.form.bio_required')]
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $bio = null;

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    private ?string $hardware = null;

    /**
     * @var Collection<int, EventArtistInfo>
     */
    #[ORM\OneToMany(
        targetEntity: EventArtistInfo::class,
        mappedBy: 'Artist',
        cascade: ['persist', 'detach'],
    ),]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private Collection $eventArtistInfos;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    #[ORM\ManyToOne(targetEntity: Member::class, inversedBy: 'artist')]
    private ?Member $member = null;

    #[Assert\NotBlank(message: 'artist.form.bio_en_required')]
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $bioEn = null;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $links = [];

    #[Assert\NotNull(message: 'artist.form.picture_required')]
    #[ORM\ManyToOne(
        targetEntity: SonataMediaMedia::class,
        cascade: ['persist', 'detach'],
    ),]
    private ?SonataMediaMedia $Picture = null;

    #[ORM\Column(type: Types::BOOLEAN, nullable: true)]
    private ?bool $copyForArchive = false;

    public function __construct()
    {
        $this->eventArtistInfos = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    #[ORM\PrePersist]
    public function setCreatedAtValue(): void
    {
        $now = new \DateTimeImmutable();
        $this->createdAt = $now;
        $this->updatedAt = $now;
    }

    #[ORM\PreUpdate]
    public function setUpdatedAtValue(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getGenre(): ?string
    {
        return $this->genre;
    }

    public function setGenre(?string $genre): self
    {
        $this->genre = $genre;

        return $this;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(?string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function getBio(): ?string
    {
        return $this->bio;
    }

    public function setBio(?string $bio): self
    {
        $this->bio = $bio;

        return $this;
    }

    public function getHardware(): ?string
    {
        return $this->hardware;
    }

    public function setHardware(?string $hardware): self
    {
        $this->hardware = $hardware;

        return $this;
    }

    /**
     * @return Collection<int, EventArtistInfo>
     */
    public function getEventArtistInfos(): Collection
    {
        return $this->eventArtistInfos;
    }

    public function addEventArtistInfo(EventArtistInfo $eventArtistInfo): self
    {
        if (!$this->eventArtistInfos->contains($eventArtistInfo)) {
            $this->eventArtistInfos[] = $eventArtistInfo;
            $eventArtistInfo->setArtist($this);
        }

        return $this;
    }

    public function removeEventArtistInfo(
        EventArtistInfo $eventArtistInfo,
    ): self {
        if ($this->eventArtistInfos->contains($eventArtistInfo)) {
            $this->eventArtistInfos->removeElement($eventArtistInfo);
            // set the owning side to null (unless already changed)
            if ($eventArtistInfo->getArtist() === $this) {
                $eventArtistInfo->setArtist(null);
            }
        }

        return $this;
    }

    public function clearEventArtistInfos(): void
    {
        $this->eventArtistInfos->clear();
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): self
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeImmutable $updatedAt): self
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    #[\Override]
    public function __toString(): string
    {
        return $this->name;
    }

    public function getMember(): ?Member
    {
        return $this->member;
    }

    public function setMember(?Member $member): self
    {
        $this->member = $member;
        if ($member instanceof Member) {
            $member->addArtist($this);
        }

        return $this;
    }

    public function getBioEn(): ?string
    {
        return $this->bioEn;
    }

    /**
     * Return the bio in the preferred language.
     * If locale is 'fi', prefer Finnish bio ($bio) then fallback to English.
     * For any other locale, prefer English bio ($bioEn) then fallback to Finnish.
     */
    public function getBioByLocale(?string $locale): ?string
    {
        if ('fi' === $locale) {
            return $this->bio ?? $this->bioEn;
        }

        return $this->bioEn ?? $this->bio;
    }

    public function setBioEn(?string $bioEn): self
    {
        $this->bioEn = $bioEn;

        return $this;
    }

    public function getLinks(): ?array
    {
        return $this->links;
    }

    public function setLinks(?array $links): self
    {
        $this->links = $links;

        return $this;
    }

    public function getPicture(): ?SonataMediaMedia
    {
        return $this->Picture;
    }

    public function setPicture(?SonataMediaMedia $Picture): self
    {
        $this->Picture = $Picture;

        return $this;
    }

    public function getCopyForArchive(): ?bool
    {
        return $this->copyForArchive;
    }

    public function setCopyForArchive(?bool $copyForArchive): self
    {
        $this->copyForArchive = $copyForArchive;

        return $this;
    }

    public function getLinkUrls(): ?string
    {
        $ret = '';
        foreach ($this->links as $link) {
            $ret .= '<a href="'.$link['url'].'">'.$link['title'].'</a>';
            if (end($this->links) !== $link) {
                $ret .= ' | ';
            }
        }

        return $ret;
    }
}
