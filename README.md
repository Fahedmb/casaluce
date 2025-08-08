# CasaLuce - Site E-commerce de Décoration

Un site e-commerce moderne développé avec Symfony 6.4 pour la vente de produits de décoration d'intérieur.

## 🚀 Fonctionnalités

### Pour les clients :
- ✅ **Page d'accueil** avec produits vedettes et catégories
- ✅ **Boutique** avec filtres par catégorie et recherche
- ✅ **Détail des produits** avec informations complètes
- ✅ **Système de panier** complet (ajout, modification, suppression)
- ✅ **Authentification** (inscription, connexion, déconnexion)
- ✅ **Profil utilisateur** avec modification des informations
- ✅ **Gestion des commandes** (historique, détail)
- ✅ **Checkout** pour finaliser les achats

### Pour les administrateurs :
- ✅ **Dashboard admin** avec statistiques
- ✅ **Gestion des commandes** (visualisation, suivi)
- ✅ **Gestion des produits** (liste, détails)
- ✅ **Gestion des utilisateurs** (liste des clients)

### Interface :
- ✅ **Design moderne** avec Bootstrap 5
- ✅ **Navigation responsive** avec contrôle d'accès
- ✅ **Interface intuitive** et user-friendly
- ✅ **Messages flash** pour les retours utilisateur

## 🛠️ Installation

### Prérequis
- PHP 8.1 ou supérieur
- Composer
- MySQL/MariaDB
- Serveur web (Apache/Nginx)

### Étapes d'installation

1. **Cloner le projet**
```bash
git clone [url-du-repo]
cd website
```

2. **Installer les dépendances**
```bash
composer install
```

3. **Configurer la base de données**
```bash
# Créer le fichier .env.local avec votre configuration
DATABASE_URL="mysql://username:password@127.0.0.1:3306/casaluce"
```

4. **Créer la base de données et les tables**
```bash
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
```

5. **Initialiser avec des données de test**
```bash
php bin/console app:init-database
```

6. **Démarrer le serveur de développement**
```bash
symfony server:start
```

## 👥 Comptes de test

Après l'initialisation, vous pouvez utiliser ces comptes :

### Administrateur
- **Email :** admin@casaluce.tn
- **Mot de passe :** admin123

### Utilisateur
- **Email :** user@casaluce.tn
- **Mot de passe :** user123

## 📁 Structure du projet

```
src/
├── Command/           # Commandes console
├── Controller/        # Contrôleurs
├── Entity/           # Entités Doctrine
├── Form/             # Formulaires
└── Repository/       # Repositories

templates/
├── admin/            # Templates admin
├── cart/             # Templates panier
├── home/             # Templates pages statiques
├── order/            # Templates commandes
├── product/          # Templates produits
├── profile/          # Templates profil
├── registration/     # Templates inscription
└── security/         # Templates authentification
```

## 🔧 Configuration

### Sécurité
- Authentification par formulaire
- Contrôle d'accès par rôles (ROLE_USER, ROLE_ADMIN)
- Hachage sécurisé des mots de passe

### Base de données
- Entités : User, Product, Category, Order, OrderItem, Cart, CartItem
- Relations bien définies entre les entités
- Index et contraintes optimisés

## 🎨 Design

- **Framework CSS :** Bootstrap 5
- **Icônes :** Font Awesome 6
- **Couleurs :** Palette moderne avec variables CSS
- **Responsive :** Design adaptatif mobile/desktop

## 🚀 Déploiement

1. **Production**
```bash
composer install --no-dev --optimize-autoloader
php bin/console cache:clear --env=prod
```

2. **Variables d'environnement**
- Configurer `APP_ENV=prod`
- Définir `APP_SECRET` pour la sécurité
- Configurer la base de données de production

## 📝 Fonctionnalités à venir

- [ ] Système de paiement (Stripe/PayPal)
- [ ] Gestion des images de produits
- [ ] Système de commentaires et avis
- [ ] Newsletter et notifications email
- [ ] API REST pour mobile
- [ ] Système de coupons et promotions
- [ ] Gestion des stocks en temps réel
- [ ] Export des commandes (PDF/Excel)

## 🤝 Contribution

1. Fork le projet
2. Créer une branche feature (`git checkout -b feature/AmazingFeature`)
3. Commit les changements (`git commit -m 'Add some AmazingFeature'`)
4. Push vers la branche (`git push origin feature/AmazingFeature`)
5. Ouvrir une Pull Request

## 📄 Licence

Ce projet est sous licence MIT. Voir le fichier `LICENSE` pour plus de détails.

## 📞 Support

Pour toute question ou problème :
- Email : mediounimontassar61@gmail.com
- Issues : Utilisez la section Issues du repository

---

**Développé avec ❤️ et Symfony 6.4** 