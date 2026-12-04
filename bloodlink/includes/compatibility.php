<?php
/**
 * ABO/Rh Blood Group Compatibility Matrix Helpers.
 * Provides lookup functions for red blood cell (RBC) donor-to-recipient matching.
 */

/**
 * Returns all valid ABO/Rh blood group strings.
 */
function getAllBloodGroups(): array
{
    return ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
}

/**
 * Given a recipient's blood group, returns an array of compatible donor blood groups.
 * Example: An A+ recipient can safely receive RBCs from A+, A-, O+, or O- donors.
 */
function getCompatibleDonorGroups(string $recipientGroup): array
{
    $matrix = [
        'O-'  => ['O-'],
        'O+'  => ['O+', 'O-'],
        'A-'  => ['A-', 'O-'],
        'A+'  => ['A+', 'A-', 'O+', 'O-'],
        'B-'  => ['B-', 'O-'],
        'B+'  => ['B+', 'B-', 'O+', 'O-'],
        'AB-' => ['AB-', 'A-', 'B-', 'O-'],
        'AB+' => ['AB+', 'AB-', 'A+', 'A-', 'B+', 'B-', 'O+', 'O-'],
    ];

    return $matrix[$recipientGroup] ?? [];
}

/**
 * Given a donor's blood group, returns an array of recipient blood groups they can donate to.
 * Used on the donor alerts page to show only medically compatible blood requests.
 */
function getCompatibleRecipientGroups(string $donorGroup): array
{
    $compatibleRecipients = [];
    foreach (getAllBloodGroups() as $recipientGroup) {
        if (in_array($donorGroup, getCompatibleDonorGroups($recipientGroup), true)) {
            $compatibleRecipients[] = $recipientGroup;
        }
    }
    return $compatibleRecipients;
}
