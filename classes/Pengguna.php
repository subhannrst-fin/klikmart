<?php

declare(strict_types=1);

/**
 * Kelas Pengguna (Parent Class)
 * Menerapkan enkapsulasi, constructor, dan polimorfisme.
 */
class Pengguna
{
    private int $id;
    protected string $nama;
    protected string $username;
    protected string $role;

    public function __construct(int $id, string $nama, string $username, string $role = 'kasir')
    {
        $this->id = $id;
        $this->nama = $nama;
        $this->username = $username;
        $this->role = $role;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getNama(): string
    {
        return $this->nama;
    }

    public function getUsername(): string
    {
        return $this->username;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function tampilkanInfo(): string
    {
        return sprintf('%s (@%s) — Peran: %s', $this->nama, $this->username, strtoupper($this->role));
    }

    public function bolehKelolaProduk(): bool
    {
        return false;
    }

    public function bolehLihatLaporan(): bool
    {
        return false;
    }

    public function ambilProfil(PDO $pdo): array
    {
        $stmt = $pdo->prepare('SELECT nama, username, role, created_at FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $this->id]);
        $row = $stmt->fetch();

        return [
            'nama' => (string) ($row['nama'] ?? $this->nama),
            'username' => (string) ($row['username'] ?? $this->username),
            'role' => (string) ($row['role'] ?? $this->role),
            'created_at' => (string) ($row['created_at'] ?? ''),
        ];
    }

    public function perbaruiNama(PDO $pdo, string $nama): void
    {
        $nama = trim($nama);
        if ($nama === '' || mb_strlen($nama) > 100) {
            throw new InvalidArgumentException('Nama tampilan wajib diisi, maksimal 100 karakter.');
        }

        $stmt = $pdo->prepare('UPDATE users SET nama = :nama WHERE id = :id');
        $stmt->execute([':nama' => $nama, ':id' => $this->id]);
        $this->nama = $nama;
    }

    public function ubahPassword(PDO $pdo, string $passwordLama, string $passwordBaru): void
    {
        if (strlen($passwordBaru) < 6) {
            throw new InvalidArgumentException('Password baru minimal 6 karakter.');
        }

        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $this->id]);
        $hash = (string) ($stmt->fetch()['password_hash'] ?? '');
        if ($hash === '' || !password_verify($passwordLama, $hash)) {
            throw new RuntimeException('Password saat ini tidak sesuai.');
        }

        $update = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        $update->execute([
            ':hash' => password_hash($passwordBaru, PASSWORD_DEFAULT),
            ':id' => $this->id,
        ]);
    }

    public static function authenticate(PDO $pdo, string $username, string $password): ?Pengguna
    {
        $stmt = $pdo->prepare('SELECT id, nama, username, password_hash, role FROM users WHERE username = :username LIMIT 1');
        $stmt->execute([':username' => trim($username)]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($password, $row['password_hash'])) {
            return null;
        }

        if ($row['role'] === 'admin') {
            return new Admin((int) $row['id'], $row['nama'], $row['username']);
        }

        return new Kasir((int) $row['id'], $row['nama'], $row['username']);
    }
}
