reda<?php declare(strict_types=1);
require_once('../config/database.php');
require_once('Produit.php');
require_once('Utilisateur.php');
class StockManager{
    private PDO $pdo;

    public function __construct() {
        $this->pdo = ConnexionBDD::getInstance();
    }
    public function transfProduit(array $row): Produit{
        return new Produit(
            $row['id'],
            $row['libelle'],
            (float)$row['prix'],
            (int)$row['quantite'],
            (int)$row['seuilAlerte'],
            $row['categorie']
        );
    }
    public function getProduitById(int $id): ?Produit{
        $stmt = $this->pdo->prepare("SELECT * FROM produits WHERE id = :id");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        if (!$row) return null;
        return $this->transfProduit($row);
    }
    public function getALLProduits(?int $categorieId=null,?string $recherche=null): array{
        $sql = "SELECT * FROM produits";
        $conditions = [];
        if ($categorieId !== null) {
            $conditions[] = "categorie = :categorie";
        }
        if ($recherche !== null && trim($recherche) !== '') {
            $conditions[] = "libelle LIKE :recherche";}
        if(!empty($conditions)){
            $sql .= " WHERE " . implode(" AND", $conditions);
        }
        $stmt = $this->pdo->prepare($sql);
        if ($categorieId !== null) {
            $stmt->bindValue(':categorie', $categorieId, PDO::PARAM_INT);
        }
        if ($recherche !== null && trim($recherche) !== '') {
            $stmt->bindValue(':recherche', "%$recherche%", PDO::PARAM_STR);
        }
        $stmt->execute();
        $rows = $stmt->fetchAll();
        $produits = [];
        foreach ($rows as $row) {
            $produits[] = $this->transfProduit($row);
        }

        return $produits;

    }
    public function getStatistiques(): array {
        $query = "SELECT COUNT(*) AS totalProduits, SUM(quantite) AS totalQuantite, SUM(prix * quantite) AS valeurTotaleStock FROM produits";
        $stmt = $this->pdo->query($query);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result;
    }
    public function ajouterProduit(Produit $p): bool{
        $query = "INSERT INTO produits (libelle, prix, quantite, seuilAlerte, categorie) 
                                VALUES (:libelle, :prix, :quantite, :seuilAlerte, :categorie)";
        $stmt = $this->pdo->prepare($query);
        return $stmt->execute([
            ':libelle' => $p->getLibelle(),
            ':prix' => $p->getPrix(),
            ':quantite' => $p->getQuantite(),
            ':seuilAlerte' => $p->getSeuilAlerte(),
            ':categorie' => $p->getCategorie()
        ]);   
    }
    public function modifierProduit(Produit $p): bool{
        //if(Utilisateur::isAdmin())
        $query = "UPDATE produits SET libelle = :libelle, prix = :prix, quantite = :quantite, seuilAlerte = :seuilAlerte, categorie = :categorie WHERE id = :id";
        $stmt = $this->pdo->prepare($query);
        return $stmt->execute([
            ':libelle' => $p->getLibelle(),
            ':prix' => $p->getPrix(),
            ':quantite' => $p->getQuantite(),
            ':seuilAlerte' => $p->getSeuilAlerte(),
            ':categorie' => $p->getCategorie(),
            ':id' => $p->getId()
        ]);
    }
    public function supprimerProduit(int $id): bool{
        // if(Utilisateur::isAdmin())
        $query = "DELETE FROM produits WHERE id = :id";
        $stmt = $this->pdo->prepare($query);
        return $stmt->execute([':id' => $id]);
    }
    public function modifierQuantite(int $idProduit, int $delta): bool{
        $produit = $this->getProduitById($idProduit);
        if (!$produit) {
            throw new InvalidArgumentException("Produit avec l'ID $idProduit non trouvé.");
        }
        $nvQuantite = $produit->getQuantite() + $delta;
        if ($nvQuantite < 0) {
            throw new InvalidArgumentException("La quantité ne peut pas être négative!!");
        }
        $query = "UPDATE produits SET quantite = :quantite WHERE id = :id";
        $stmt = $this->pdo->prepare($query);
        return $stmt->execute([
            ':quantite' => $nvQuantite,
            ':id' => $idProduit
        ]);
        
    }
    public function exporterStockCSV(string $filename): void{  
        $produits = $this->getALLProduits();
        $file = fopen($filename, 'w');
        fputcsv($file, ['ID', 'Libelle', 'Prix', 'Quantite', 'SeuilAlerte', 'Categorie']);
        foreach ($produits as $produit) {
            fputcsv($file, [
                $produit->getId(),
                $produit->getLibelle(),
                $produit->getPrix(),
                $produit->getQuantite(),
                $produit->getSeuilAlerte(),
                $produit->getCategorie()
            ]);
        }
        fclose($file);
    }
}