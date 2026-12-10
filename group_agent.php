<?php
/**
 * E. Group Agent
 * Responsibilities:
 *  - Manage group trip membership & organiser/member roles
 *  - Aggregate shared member preferences for a trip
 */

declare(strict_types=1);

class GroupAgent
{
    public function syncCreatorMembership(PDO $pdo, int $tripId, int $userId, bool $isGroupTrip): void
    {
        if (!$isGroupTrip) {
            return;
        }
        $stmt = $pdo->prepare(
            'INSERT INTO group_members (trip_id, user_id, role)
             VALUES (?, ?, "organiser")
             ON DUPLICATE KEY UPDATE role = "organiser"'
        );
        $stmt->execute([$tripId, $userId]);
    }

    public function getGroupSummary(PDO $pdo, int $tripId): array
    {
        $stmt = $pdo->prepare(
            'SELECT gm.membership_id, gm.role, gm.joined_at, u.user_id, u.name, u.email, u.travel_interests
             FROM group_members gm
             INNER JOIN users u ON u.user_id = gm.user_id
             WHERE gm.trip_id = ?
             ORDER BY (gm.role = "organiser") DESC, gm.joined_at ASC'
        );
        $stmt->execute([$tripId]);
        $members = $stmt->fetchAll();

        $invStmt = $pdo->prepare(
            'SELECT invitation_id, invitee_email, role, status, created_at
             FROM group_invitations
             WHERE trip_id = ?
             ORDER BY created_at DESC'
        );
        $invStmt->execute([$tripId]);
        $invitations = $invStmt->fetchAll();

        // Merge member interests
        $combinedInterests = [];
        foreach ($members as $m) {
            $ints = json_decode((string) ($m['travel_interests'] ?? '[]'), true);
            if (is_array($ints)) {
                foreach ($ints as $i) {
                    $combinedInterests[$i] = ($combinedInterests[$i] ?? 0) + 1;
                }
            }
        }
        arsort($combinedInterests);

        return [
            'members' => $members,
            'invitations' => $invitations,
            'shared_interests' => array_keys($combinedInterests),
        ];
    }
}
