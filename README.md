# Affinités

Petit site de rencontres fait avec Symfony (projet de Programmation Web, L3 MIAGE).
On choisit un profil, on envoie des cœurs, et quand deux profils s'envoient un cœur, c'est un match.

## Lancer le projet

Ce dépôt contient seulement le projet Symfony. Pour le lancer, il faut le Docker du TP3
(les fichiers `docker-compose.yml`, `Dockerfile` et `nginx.conf`). Ces fichiers ne sont pas dans ce dépôt.

Le dossier `apptuteur` doit être posé à côté de ces trois fichiers, comme ça :

```
dossier_docker/
├── docker-compose.yml
├── Dockerfile
├── nginx.conf
└── apptuteur/
```

1. Ouvrir un terminal dans `mon_projet_docker` (là où il y a `docker-compose.yml`), puis télécharger le projet :

   ```
   git clone https://github.com/murielle-ayihou/apptuteur.git
   ```

2. Démarrer Docker et entrer dans le conteneur :

   ```
   docker-compose up -d
   docker exec -it symfony_app bash
   ```

3. Dans le conteneur :

   ```
   cd apptuteur
   composer install
   php bin/console doctrine:migrations:migrate
   php bin/console app:charger-profils
   ```

4. Ouvrir <http://localhost:8000/demo/connexion>
   (phpMyAdmin : <http://localhost:8082>, utilisateur `user`, mot de passe `password`).

Pour repartir d'une base vide :

```
php bin/console doctrine:schema:drop --force --full-database
php bin/console doctrine:migrations:migrate
php bin/console app:charger-profils
```

La commande `app:charger-profils` charge 12 profils. On peut la relancer, elle ne crée pas deux fois le même profil.

## Comment ça marche

Il n'y a pas de vraie connexion. Sur `/demo/connexion` on choisit un profil, et son pseudo apparaît dans le menu.
Ensuite on peut :

- voir, chercher, créer et modifier des profils ;
- aller sur **Découvrir** pour trouver des profils (filtre par ville et par âge) ;
- envoyer un cœur, et le retirer dans **Mes cœurs** ;
- voir les **Statistiques**.

## Routes (`php bin/console debug:router`)

| Nom | Méthode | Chemin |
| `demo_connexion` | GET | `/demo/connexion` |
| `demo_choisir` | POST | `/demo/connexion/{id}` |
| `demo_deconnexion` | POST | `/demo/deconnexion` |
| `profil_index` | GET | `/profils` |
| `profil_show` | GET | `/profils/{id}` |
| `profil_nouveau` | GET, POST | `/profils/nouveau` |
| `profil_modifier` | GET, POST | `/profils/{id}/modifier` |
| `profil_decouvrir` | GET | `/decouvrir` |
| `coeur_envoyer` | POST | `/profils/{id}/coeur` |
| `coeur_mes_coeurs` | GET | `/mes-coeurs` |
| `coeur_retirer` | POST | `/coeurs/{id}/retirer` |
| `stats_index` | GET | `/statistiques` |

Il y a aussi des routes des TP d'avant (`/tuteurs`, `/tuteur/nouveau`, `/bonjour/{nom}`, `/calcul/{nombre}`...).
Elles ne font pas partie d'Affinités.

## Mes choix

- Je garde seulement l'identifiant du profil dans la session, pas l'objet. Je recharge le profil
  depuis la base à chaque fois.
- L'entité `Coeur` a deux relations `ManyToOne` vers `Profil` (émetteur et destinataire),
  avec une contrainte unique pour ne pas envoyer deux fois le même cœur.
- Envoyer et retirer un cœur se fait en POST avec un jeton CSRF, parce que ça modifie la base.
- Pour retirer un cœur, je vérifie côté serveur que c'est bien le mien. Sinon, erreur 403.
- Un match n'est pas enregistré : je le calcule avec une requête. Si on retire un cœur, le match disparaît.
- Dans Découvrir, le filtre par âge utilise la date de naissance, parce que l'âge est calculé en PHP
  et n'est pas une colonne de la base.
- Le style est dans un seul fichier : `public/css/app.css`.
