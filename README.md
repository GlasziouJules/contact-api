# API de contacts

TP Symfony avec PostgreSQL et Docker.

## Lancement

Avec Docker et Docker Compose installés :

```bash
docker compose up -d --build
```

L’API est accessible sur http://localhost:8080. Les migrations sont exécutées au démarrage.

## Routes

- `POST /contact` : créer un contact (201).
- `GET /contact/{id}` : récupérer un contact (200 ou 404).
- `PATCH /contact/{id}` : modifier un contact (200 ou 404).

Pour POST et PATCH, envoyer un objet JSON avec les trois champs :

```json
{
  "email": "jean@example.com",
  "object": "Demande de devis",
  "content": "Bonjour, je souhaite recevoir un devis."
}
```

L’email doit être valide et faire moins de 255 caractères. L’objet doit contenir 10 à 50 caractères et le contenu 10 à 5000 caractères. Les trois champs sont obligatoires et ne peuvent pas être null.

Un JSON invalide renvoie 400, des champs invalides 422. Une nouvelle création avec le même email avant une minute renvoie 429.

Des exemples sont disponibles dans `requests.http`.

## Arrêt

```bash
docker compose down
```

Pour supprimer également les données :

```bash
docker compose down -v
```
