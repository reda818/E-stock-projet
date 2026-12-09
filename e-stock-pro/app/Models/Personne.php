<?php 
abstract class Personne {
    protected function __construct(
        protected string $nom,
        protected string $prenom,
        protected string $email,
    ){}
    
    }