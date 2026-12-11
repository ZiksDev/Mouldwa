USE mouldwavpro;
SET NAMES utf8mb4;

INSERT INTO pharmacie (id_pharmacie, nom, ville, adresse, telephone, horaires, garde, statut) VALUES
(1, 'Pharmacie Centrale', 'Casablanca', '12 Bd Mohammed V', '0522123456', '08:30 - 21:00', 1, 'active'),
(2, 'Pharmacie Al Amal', 'Casablanca', '45 Rue Ibn Tachfine', '0522234567', '09:00 - 20:00', 0, 'active'),
(3, 'Pharmacie Atlas', 'Casablanca', '8 Av. Hassan II', '0522345678', '09:00 - 22:00', 1, 'active'),
(4, 'Pharmacie Ibn Sina', 'Rabat', '23 Rue Oued Fès, Agdal', '0537456789', '08:00 - 20:30', 0, 'active'),
(5, 'Pharmacie Al Farah', 'Casablanca', '90 Bd Zerktouni, Maarif', '0522567890', '09:00 - 19:00', 0, 'inactive');

INSERT INTO medicament (id_medicament, nom, substance_active, categorie, dosage, forme, laboratoire, prix, ordonnance, description) VALUES
(1, 'Doliprane', 'Paracétamol', 'Antidouleur', '1000 mg', 'Comprimé', 'Sanofi', 18.50, 0, 'Traitement de la douleur et de la fièvre.'),
(2, 'Efferalgan', 'Paracétamol', 'Antidouleur', '500 mg', 'Comprimé effervescent', 'UPSA', 16.00, 0, 'Douleurs légères à modérées et fièvre.'),
(3, 'Amoxicilline', 'Amoxicilline', 'Antibiotique', '500 mg', 'Gélule', 'Sothema', 32.00, 1, 'Antibiotique pour infections bactériennes.'),
(4, 'Augmentin', 'Amoxicilline + acide clavulanique', 'Antibiotique', '1 g', 'Comprimé', 'GSK', 68.00, 1, 'Antibiotique à large spectre.'),
(5, 'Ventoline', 'Salbutamol', 'Respiratoire', '100 µg', 'Aérosol', 'GSK', 27.50, 1, 'Soulagement de la crise d''asthme.'),
(6, 'Aspirine', 'Acide acétylsalicylique', 'Antidouleur', '500 mg', 'Comprimé', 'Bayer', 14.00, 0, 'Douleur, fièvre, inflammation.'),
(7, 'Smecta', 'Diosmectite', 'Digestif', '3 g', 'Sachet', 'Ipsen', 29.00, 0, 'Traitement de la diarrhée.'),
(8, 'Spasfon', 'Phloroglucinol', 'Digestif', '80 mg', 'Comprimé', 'Teva', 24.50, 0, 'Douleurs spasmodiques de l''intestin.'),
(9, 'Voltarène', 'Diclofénac', 'Anti-inflammatoire', '50 mg', 'Comprimé', 'Novartis', 35.00, 1, 'Douleurs inflammatoires et rhumatismes.'),
(10, 'Cetirizine', 'Cétirizine', 'Antiallergique', '10 mg', 'Comprimé', 'Pharma 5', 22.00, 0, 'Rhinite allergique et urticaire.');

INSERT INTO stock (id_pharmacie, id_medicament, quantite, seuil_alerte, date_expiration) VALUES
(1, 1, 45, 10, '2028-06-30'),
(1, 2, 30, 10, '2027-03-15'),
(1, 3, 0, 5, NULL),
(1, 5, 12, 5, '2026-01-31'),
(1, 7, 4, 5, '2027-09-01'),
(2, 1, 20, 10, '2027-11-20'),
(2, 3, 15, 5, '2027-05-10'),
(2, 4, 0, 5, NULL),
(2, 6, 60, 10, '2028-02-28'),
(2, 8, 25, 5, '2027-12-31'),
(2, 10, 3, 5, '2027-08-15'),
(3, 1, 8, 10, '2027-10-01'),
(3, 2, 50, 10, '2028-04-30'),
(3, 3, 22, 5, '2027-07-07'),
(3, 5, 0, 5, NULL),
(3, 7, 35, 5, '2028-01-15'),
(3, 9, 14, 5, '2027-06-30'),
(4, 1, 33, 10, '2028-03-31'),
(4, 4, 10, 5, '2027-12-01'),
(4, 6, 0, 10, NULL),
(4, 9, 6, 5, '2027-04-20'),
(4, 10, 18, 5, '2028-09-30'),
(5, 1, 40, 10, '2028-05-05'),
(5, 8, 12, 5, '2027-10-10'),
(5, 3, 2, 5, '2027-02-28');

INSERT INTO utilisateur (nom, email, mot_de_passe, role, id_pharmacie) VALUES
('Administrateur', 'admin@mouldwa.ma', '$2y$10$UQh9Q5XizmHtaF6zQQeYLOUpCQNYr4J2jh8pXN/Ih5JB66w3/LhR6', 'admin', NULL),
('Karim Benjelloun', 'pharmacien1@mouldwa.ma', '$2y$10$s1ybUzpLEHTcmRyEzSff/OmzGUOhNtM0xT6/yvqROWsNuwDW4Xzk.', 'pharmacien', 1),
('Sara El Idrissi', 'pharmacien2@mouldwa.ma', '$2y$10$s1ybUzpLEHTcmRyEzSff/OmzGUOhNtM0xT6/yvqROWsNuwDW4Xzk.', 'pharmacien', 2),
('Youssef Alaoui', 'pharmacien3@mouldwa.ma', '$2y$10$s1ybUzpLEHTcmRyEzSff/OmzGUOhNtM0xT6/yvqROWsNuwDW4Xzk.', 'pharmacien', 3);

INSERT INTO demande (nom_pharmacie, ville, adresse, telephone, nom_responsable, email, mot_de_passe, statut) VALUES
('Pharmacie Nour', 'Casablanca', '17 Rue Allal Ben Abdellah', '0522678901', 'Nadia Tazi', 'nour@exemple.ma', '$2y$10$s1ybUzpLEHTcmRyEzSff/OmzGUOhNtM0xT6/yvqROWsNuwDW4Xzk.', 'en_attente'),
('Pharmacie Marina', 'Rabat', '5 Av. Mohammed VI', '0537789012', 'Omar Bennani', 'marina@exemple.ma', '$2y$10$s1ybUzpLEHTcmRyEzSff/OmzGUOhNtM0xT6/yvqROWsNuwDW4Xzk.', 'en_attente');
