#!/bin/bash
# Script de configuration ParcoursAvenir pour Windows (PowerShell)

echo "=================================="
echo "Setup ParcoursAvenir"
echo "=================================="
echo ""

# Vérifier que XAMPP est accessible
if [ ! -d "C:\xampp" ]; then
    echo "❌ XAMPP non détecté"
    exit 1
fi

echo "✓ XAMPP trouvé"
echo ""
echo "ÉTAPES À SUIVRE:"
echo "1. Démarrer XAMPP (Apache + MySQL)"
echo "2. Accéder à phpMyAdmin: http://localhost/phpmyadmin"
echo "3. Importer la base de données parcoursavenir.sql"
echo ""
echo "Accès l'application:"
echo "→ http://localhost/Hackathon2026/parcouravenir/public/"
echo ""
echo "Test de diagnostic:"
echo "→ http://localhost/Hackathon2026/parcouravenir/public/diag.php"
