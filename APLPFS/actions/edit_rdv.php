<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: ../index.php');
    exit();
}

include '../includes/db.php'; // connexion PDO

// Vérifier que l'on a un ID
if (!isset($_GET['id'])) {
    header('Location: ../rendez_vous.php?error=1');
    exit();
}

$id = intval($_GET['id']);

// Récupérer les données du rendez-vous
try {
    $stmt = $pdo->prepare("
        SELECT rdv.*, 
               p.prenom, p.nom AS patient_nom,
               m.nom AS medecin_nom
        FROM rendez_vous rdv
        JOIN patients p ON rdv.patient_id = p.id
        JOIN personnel m ON rdv.personnel_id = m.id
        WHERE rdv.id = :id
    ");
    $stmt->execute([':id' => $id]);
    $rdv = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$rdv) {
        header('Location: ../rendez_vous.php?error=2');
        exit();
    }
} catch (PDOException $e) {
    echo "Erreur : " . $e->getMessage();
    exit();
}
?>

<!-- Modal Edit Rendez-vous -->
<div id="editRdvModal" class="modal" style="display:flex;">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Modifier le Rendez-vous</h2>
            <button class="close-btn" onclick="closeModal()">&times;</button>
        </div>
        <form method="POST" action="edit_rdv_process.php">
            <input type="hidden" name="id" value="<?php echo $rdv['id']; ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label for="patient">Patient</label>
                    <select id="patient" name="patient" required>
                        <option value="<?php echo $rdv['patient_id']; ?>">
                            <?php echo htmlspecialchars($rdv['prenom'] . ' ' . $rdv['patient_nom']); ?>
                        </option>
                        <?php
                        $patientsStmt = $pdo->query("SELECT id, prenom, nom FROM patients ORDER BY nom ASC");
                        foreach ($patientsStmt->fetchAll(PDO::FETCH_ASSOC) as $p) {
                            if ($p['id'] != $rdv['patient_id']) {
                                echo "<option value='{$p['id']}'>" . htmlspecialchars($p['prenom'] . ' ' . $p['nom']) . "</option>";
                            }
                        }
                        ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="medecin">Médecin</label>
                    <select id="medecin" name="medecin" required>
                        <option value="<?php echo $rdv['personnel_id']; ?>">
                            <?php echo htmlspecialchars($rdv['medecin_nom']); ?>
                        </option>
                        <?php
                        $medecinsStmt = $pdo->query("SELECT id, nom FROM personnel ORDER BY nom ASC");
                        foreach ($medecinsStmt->fetchAll(PDO::FETCH_ASSOC) as $m) {
                            if ($m['id'] != $rdv['personnel_id']) {
                                echo "<option value='{$m['id']}'>" . htmlspecialchars($m['nom']) . "</option>";
                            }
                        }
                        ?>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="date_rdv">Date</label>
                        <input type="date" id="date_rdv" name="date_rdv" value="<?php echo $rdv['date_rdv']; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="heure_rdv">Heure</label>
                        <input type="time" id="heure_rdv" name="heure_rdv" value="<?php echo substr($rdv['heure_rdv'], 0, 5); ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="type_rdv">Type de consultation</label>
                    <select id="type_rdv" name="type_rdv" required>
                        <option value="Consultation" <?php if($rdv['type_consultation']=='Consultation') echo 'selected'; ?>>Consultation</option>
                        <option value="Suivi" <?php if($rdv['type_consultation']=='Suivi') echo 'selected'; ?>>Suivi</option>
                        <option value="Contrôle" <?php if($rdv['type_consultation']=='Contrôle') echo 'selected'; ?>>Contrôle</option>
                        <option value="Urgence" <?php if($rdv['type_consultation']=='Urgence') echo 'selected'; ?>>Urgence</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="statut">Statut</label>
                    <select id="statut" name="statut" required>
                        <option value="En attente" <?php if($rdv['statut']=='En attente') echo 'selected'; ?>>En attente</option>
                        <option value="Confirmé" <?php if($rdv['statut']=='Confirmé') echo 'selected'; ?>>Confirmé</option>
                        <option value="Annulé" <?php if($rdv['statut']=='Annulé') echo 'selected'; ?>>Annulé</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="notes">Notes</label>
                    <textarea id="notes" name="notes" rows="3"><?php echo htmlspecialchars($rdv['notes']); ?></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal()">Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<script>
function closeModal() {
    document.getElementById('editRdvModal').style.display = 'none';
}
</script>
