<?php
 require_once('Personne.php');

 class Utilisateur extends Personne{
    private string $motDepasse;
    private string $role;
    public function __construct(string $nom,string $prenom,string $email, string $motDepasse,string $role)
    {
        if ($role !== 'ADMIN' && $role !== 'GESTIONNAIRE'){
            throw new InvalidArgumentException("Le rôle doit être 'ADMIN' ou 'GESTIONNAIRE'.");
        }
        else {$this->role = $role;}
        parent::__construct($nom, $prenom, $email);
        $this->motDepasse = password_hash($motDepasse, PASSWORD_DEFAULT);
    }
    public function isAdmin(string $role): bool {
        if ($role === 'ADMIN') return true;
        return false;
    }
 }