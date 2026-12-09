<?php

namespace App\Controller;

use App\Dto\ContactInput;
use App\Entity\Contact;
use App\Repository\ContactRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/contact', format: 'json')]
final class ContactController extends AbstractController
{
    private const RATE_LIMIT_SECONDS = 60;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ContactRepository $contacts,
        private readonly ValidatorInterface $validator,
    ) {
    }

    #[Route('', name: 'contact_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $input = $this->parsePayload($request);
        if ($errors = $this->validate($input)) {
            return $errors;
        }

        $now = new \DateTimeImmutable();
        $last = $this->contacts->findLatestByEmailSince(
            $input->email,
            $now->modify(sprintf('-%d seconds', self::RATE_LIMIT_SECONDS)),
        );
        if (null !== $last) {
            $retryAfter = max(1, self::RATE_LIMIT_SECONDS - ($now->getTimestamp() - $last->getDateOfCreation()->getTimestamp()));

            return new JsonResponse(
                [
                    'error' => 'Trop de requêtes',
                    'message' => sprintf(
                        'Un contact a déjà été enregistré avec cet email il y a moins d\'une minute. Réessayez dans %d seconde(s).',
                        $retryAfter,
                    ),
                ],
                Response::HTTP_TOO_MANY_REQUESTS,
                ['Retry-After' => (string) $retryAfter],
            );
        }

        $contact = new Contact($input->email, $input->object, $input->content);
        $this->em->persist($contact);
        $this->em->flush();

        return new JsonResponse(
            $contact->toArray(),
            Response::HTTP_CREATED,
            ['Location' => $this->generateUrl('contact_show', ['id' => $contact->getId()])],
        );
    }

    #[Route('/{id}', name: 'contact_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $contact = $this->contacts->find($id);
        if (null === $contact) {
            return $this->notFound($id);
        }

        return new JsonResponse($contact->toArray(), Response::HTTP_OK);
    }

    #[Route('/{id}', name: 'contact_update', requirements: ['id' => '\d+'], methods: ['PATCH'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $contact = $this->contacts->find($id);
        if (null === $contact) {
            return $this->notFound($id);
        }

        $input = $this->parsePayload($request);
        if ($errors = $this->validate($input)) {
            return $errors;
        }

        $contact
            ->setEmail($input->email)
            ->setObject($input->object)
            ->setContent($input->content)
            ->setDateOfUpdate(new \DateTimeImmutable());

        $this->em->flush();

        return new JsonResponse($contact->toArray(), Response::HTTP_OK);
    }

    private function parsePayload(Request $request): ContactInput
    {
        $body = $request->getContent();
        if ('' === trim($body)) {
            throw new BadRequestHttpException('Le corps de la requête est vide : un payload JSON est attendu.');
        }

        try {
            $data = json_decode($body, false, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new BadRequestHttpException('Le corps de la requête n\'est pas un JSON valide : '.$e->getMessage(), $e);
        }

        if (!$data instanceof \stdClass) {
            throw new BadRequestHttpException('Le payload JSON doit être un objet contenant les propriétés "email", "object" et "content".');
        }

        return ContactInput::fromArray((array) $data);
    }

    private function validate(ContactInput $input): ?JsonResponse
    {
        $violations = $this->validator->validate($input);
        if (0 === \count($violations)) {
            return null;
        }

        $errors = [];
        foreach ($violations as $violation) {
            $errors[$violation->getPropertyPath()][] = $violation->getMessage();
        }

        return new JsonResponse(
            ['error' => 'Données invalides', 'violations' => $errors],
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );
    }

    private function notFound(int $id): JsonResponse
    {
        return new JsonResponse(
            ['error' => 'Contact introuvable', 'message' => sprintf('Aucun contact trouvé avec l\'id %d.', $id)],
            Response::HTTP_NOT_FOUND,
        );
    }
}
