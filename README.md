# Plateforme SaaS - Transfert d'Unités & Souscription

Plateforme SaaS permettant aux Boss (grossistes) de gérer un réseau de Partenaires pour la vente de pass et transferts d'unités en Côte d'Ivoire.

## Stack technique
- PHP (Backend)
- HTML / CSS / JavaScript (Frontend)
- MySQL / MariaDB (Base de données)

## Structure du projet

```
projet-saas-transfert/
├── public/          → Point d'entrée (accessible navigateur)
├── app/             → Cœur de l'application
│   ├── config/      → Configuration
│   ├── core/        → Classes de base
│   ├── models/      → Modèles
│   ├── controllers/ → Contrôleurs
│   ├── services/    → Logique métier
│   ├── middleware/  → Sécurité & rôles
│   └── helpers/     → Fonctions utilitaires
├── views/           → Templates HTML
├── storage/         → Logs, uploads, cache
├── gateway/         → Passerelle Android
└── database/        → Schéma & données de démo
```

## Installation

1. Cloner / copier le projet dans votre serveur (XAMPP, Laragon, etc.)
2. Créer une base de données MySQL
3. Importer `database/migrations/schema.sql`
   - Pour une installation existante qui utilisait les anciennes offres propres à chaque Boss, sauvegarder d’abord la base puis appliquer `database/migrations/003_global_offer_catalog.sql`. Cette migration convertit les offres en catalogue global et conserve le prix de vente et l’activation de chaque Boss.
   - Appliquer aussi `database/migrations/004_plan_client_platform.sql` aux bases existantes pour ajouter l’option d’espace Client aux plans SaaS. Le schéma frais la contient déjà.
   - Appliquer `database/migrations/005_boss_general_accounts.sql` pour créer les comptes généraux, le journal des mouvements et les dates indépendantes de remise à zéro des plafonds.
   - Appliquer `database/migrations/006_dynamic_subscription_plans.sql` pour ajouter les essais de durée configurable et initialiser les plans Frère, Starter, Pro et Business. Le script `database/setup-mysql.sh` applique cette migration automatiquement après les données de démonstration.
   - Appliquer `database/migrations/007_client_checkout_safety.sql` pour rattacher les achats self-service au compte Client et créer le suivi des réclamations. Le script d’installation l’applique également.
4. Configurer les variables MySQL dans `.env`
5. Créer le premier compte propriétaire avec `php database/seeds/create-superadmin.php`, puis choisir un identifiant de connexion unique et un mot de passe fort (12 caractères minimum). Ce script est réservé à la ligne de commande et n’utilise aucun mot de passe par défaut.
6. Pointer le virtual host vers le dossier `public/`

Le compte Boss de démonstration demeure un compte Boss : il n’est pas automatiquement promu Super Admin. Le Super Admin gère le catalogue global et les comptes SaaS ; chaque Boss configure ses propres offres activées et prix de vente ; les Partenaires ne voient que les offres activées par leur Boss.

La console Super Admin fournit la gestion et le détail des Boss (`/superadmin/bosses.php`, `/superadmin/boss/detail.php`, `/superadmin/boss/form.php`), le catalogue global (`/superadmin/offres.php` avec création/modification intégrées), les plans (`/superadmin/plans.php` avec création/modification intégrées), les transactions, les statistiques, les journaux et les paramètres de configuration. Les paramètres visibles sont informatifs ; les variables d’environnement et secrets restent gérés hors interface Web dans `.env`.

Les limites de partenaires et transactions mensuelles peuvent être fixées à `0` pour être illimitées. Les prix de l’essai, de la semaine, du mois, du trimestre et de l’année, ainsi que les fonctionnalités, sont modifiables depuis `/superadmin/plans.php`. Un Boss peut créer son compte depuis `/auth/register.php` : le plan Frère gratuit lui est attribué une seule fois à l’inscription, puis il voit les plans et tarifs disponibles dans `/boss/abonnement.php`. Le Super Admin peut aussi créer un Boss depuis la console avec le plan sélectionné, par défaut l’essai Frère; une deuxième période gratuite ne peut pas être affectée au même Boss. Les quotas sont contrôlés au moment de la création des partenaires et des ventes. Un abonnement absent, expiré ou lié à un plan désactivé place le Boss en lecture seule. Aucun paiement en ligne ni calcul de prorata n’est intégré : le paiement et les changements de formule restent gérés manuellement/hors plateforme.

Le Boss consulte et recharge son Compte Général depuis `/boss/compte-general.php`. Les recharges enregistrées sont des mouvements manuels (aucun paiement mobile n’est initié). Une vente réussie débite le coût opérateur du solde, consomme le prix de vente sur les plafonds et écrit un mouvement rattaché à la transaction. L’installation existante commence avec un solde général nul ; aucun solde fictif n’est crédité automatiquement.

Le parcours d’achat Client vérifie le format ivoirien du numéro (10 chiffres, indicatif `+225`, `225` ou `00225` facultatif) et compare son préfixe au réseau de l’offre, en direct puis côté serveur. Les préfixes ne permettent pas de détecter une portabilité : une confirmation du réseau actuel exige une interrogation du prestataire. Le parcours reste bloqué tant qu’aucun prestataire Mobile Money n’est connecté : aucune commande n’est créée, aucun paiement n’est déclaré réussi et le Compte Général n’est pas débité. Les anciens achats self-service sont affichés « À vérifier » car ils ne disposent pas de confirmation de paiement opérateur; les nouveaux achats devront être créés après confirmation de l’API du prestataire. Le Client peut signaler un problème depuis le détail d’un achat, et le Boss responsable le traite dans `/boss/reclamations.php`. Les reçus et réclamations ne remplacent pas une confirmation de paiement opérateur.

La vérification du téléphone et la réinitialisation du mot de passe Client utilisent encore un code OTP de démonstration affiché dans l’application; configurez une passerelle SMS et retirez ce mode démo avant toute mise en production publique.

## Rôles

- **Boss** : Administrateur / Grossiste
- **Super Admin** : Propriétaire de la plateforme SaaS
- **Partenaire** : Agent terrain
- **Client** : Utilisateur final (optionnel au MVP)

## Auteur
Projet en cours de conception - 2026
# unit-flow.ci
