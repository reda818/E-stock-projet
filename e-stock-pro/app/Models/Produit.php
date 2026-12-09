<?php
class Produit {

private int $id;
private string $libelle;
private float $prix;
private int $quantite;
private int $seuilAlerte;
private string $categorie;

public function __construct(int $id, string $libelle, float $prix, int $quantite, int $seuilAlerte, string $categorie) {
    if ($prix <0 && $quantite <0 && $seuilAlerte <0){
    throw new InvalidArgumentException("Les valeurs ne peuvent pas être négatives.");
    }
    $this->id = $id;
    $this->libelle = $libelle;
    $this->prix = $prix;
    $this->quantite = $quantite;
    $this->seuilAlerte = $seuilAlerte;
    $this->categorie = $categorie;
    }
public function getId(): int {
    return $this->id;}
public function getLibelle(): string {
    return $this->libelle;}
public function getPrix(): float {
    return $this->prix;}
public function getQuantite(): int {
    return $this->quantite;}
public function getSeuilAlerte(): int {
    return $this->seuilAlerte;}
public function getCategorie(): string {
    return $this->categorie;}
public function setPrix(float $prix): void {
    if ($prix < 0) {
        throw new InvalidArgumentException("Le prix ne peut pas être négatif.");
    }
    $this->prix = $prix;}
public function setQuantite(int $quantite): void {
    if ($quantite < 0) {
        throw new InvalidArgumentException("La quantité ne peut pas être négative.");
    }
    $this->quantite = $quantite;}
public function estEnAlerte(): bool {
    return $this->quantite <= $this->seuilAlerte;
}
public function __toString(): string {
    return "Produit: {$this->libelle}, Prix: {$this->prix}, Quantité: {$this->quantite}, Seuil d'alerte: {$this->seuilAlerte}, Catégorie: {$this->categorie}";
}
}