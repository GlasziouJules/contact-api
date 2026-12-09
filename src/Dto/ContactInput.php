<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class ContactInput
{
    #[Assert\Sequentially([
        new Assert\NotNull(message: "L'email est obligatoire et ne peut pas être null."),
        new Assert\Type(type: 'string', message: "L'email doit être une chaîne de caractères."),
        new Assert\NotBlank(message: "L'email ne peut pas être vide."),
        new Assert\Length(max: 254, maxMessage: "L'email doit faire moins de 255 caractères."),
        new Assert\Email(message: "L'email {{ value }} n'est pas une adresse email valide.", mode: Assert\Email::VALIDATION_MODE_HTML5),
    ])]
    public mixed $email = null;

    #[Assert\Sequentially([
        new Assert\NotNull(message: "L'objet est obligatoire et ne peut pas être null."),
        new Assert\Type(type: 'string', message: "L'objet doit être une chaîne de caractères."),
        new Assert\Length(
            min: 10,
            max: 50,
            minMessage: "L'objet doit contenir au moins {{ limit }} caractères.",
            maxMessage: "L'objet doit contenir au plus {{ limit }} caractères.",
        ),
    ])]
    public mixed $object = null;

    #[Assert\Sequentially([
        new Assert\NotNull(message: 'Le contenu est obligatoire et ne peut pas être null.'),
        new Assert\Type(type: 'string', message: 'Le contenu doit être une chaîne de caractères.'),
        new Assert\Length(
            min: 10,
            max: 5000,
            minMessage: 'Le contenu doit contenir au moins {{ limit }} caractères.',
            maxMessage: 'Le contenu doit contenir au plus {{ limit }} caractères.',
        ),
    ])]
    public mixed $content = null;

    public static function fromArray(array $data): self
    {
        $input = new self();
        $input->email = $data['email'] ?? null;
        $input->object = $data['object'] ?? null;
        $input->content = $data['content'] ?? null;

        return $input;
    }
}
