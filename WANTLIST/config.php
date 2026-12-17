
<?php
class Database
{
    private $db;
    private $servername = "localhost";
    private $username = "root";
    private $password = "";
    private $dbname = "wantlist";
    private $port = "3306";

    public function __construct()
    {
        try {
            $this->db = new PDO(
                "mysql:host=$this->servername;port=$this->port;dbname=$this->dbname;charset=utf8mb4",
                $this->username,
                $this->password
            );

            $this->db->setAttribute(
                PDO::ATTR_ERRMODE,
                PDO::ERRMODE_EXCEPTION
            );

            $this->db->setAttribute(
                PDO::ATTR_DEFAULT_FETCH_MODE,
                PDO::FETCH_ASSOC
            );

        } catch (PDOException $e) {
            die("Koneksi database gagal: " . $e->getMessage());
        }
    }

    // Menampilkan seluruh data
    public function show($tabel)
    {
        $query = $this->db->prepare("SELECT * FROM `$tabel`");
        $query->execute();

        return $query->fetchAll();
    }

    // Mengambil data berdasarkan kondisi
    public function getWhere($tabel, $where)
    {
        $conditions = [];
        $values = [];

        foreach ($where as $key => $value) {
            $conditions[] = "`$key` = ?";
            $values[] = $value;
        }

        $condition = implode(" AND ", $conditions);

        $query = $this->db->prepare(
            "SELECT * FROM `$tabel` WHERE $condition"
        );

        $query->execute($values);

        return $query->fetchAll();
    }

    // Mengambil satu data berdasarkan kondisi
    public function get($tabel, $where)
    {
        $conditions = [];
        $values = [];

        foreach ($where as $key => $value) {
            $conditions[] = "`$key` = ?";
            $values[] = $value;
        }

        $condition = implode(" AND ", $conditions);

        $query = $this->db->prepare(
            "SELECT * FROM `$tabel` WHERE $condition LIMIT 1"
        );

        $query->execute($values);

        return $query->fetch();
    }

    // Menghitung data berdasarkan kondisi
    public function countWhere($tabel, $where)
    {
        $conditions = [];
        $values = [];

        foreach ($where as $key => $value) {
            $conditions[] = "`$key` = ?";
            $values[] = $value;
        }

        $condition = implode(" AND ", $conditions);

        $query = $this->db->prepare(
            "SELECT COUNT(*) FROM `$tabel` WHERE $condition"
        );

        $query->execute($values);

        return $query->fetchColumn();
    }

    // Menghapus data
    public function del($tabel, $where)
    {
        $conditions = [];
        $values = [];

        foreach ($where as $key => $value) {
            $conditions[] = "`$key` = ?";
            $values[] = $value;
        }

        $condition = implode(" AND ", $conditions);

        $query = $this->db->prepare(
            "DELETE FROM `$tabel` WHERE $condition"
        );

        $query->execute($values);

        return $query->rowCount();
    }

    // Menambahkan data
    public function insert($tabel, $data = [])
    {
        try {
            $columns = array_keys($data);
            $values = array_values($data);

            $columnString = implode(
                ", ",
                array_map(function ($column) {
                    return "`$column`";
                }, $columns)
            );

            $placeholder = implode(
                ", ",
                array_fill(0, count($values), "?")
            );

            $query = "INSERT INTO `$tabel` ($columnString)
                      VALUES ($placeholder)";

            $statement = $this->db->prepare($query);
            $statement->execute($values);

            return 1;

        } catch (PDOException $e) {
            return 0;
        }
    }

    // Memperbarui data
    public function save($tabel, $setvals = [], $condition = [])
    {
        try {
            $set = [];
            $values = [];

            foreach ($setvals as $key => $value) {
                $set[] = "`$key` = ?";
                $values[] = $value;
            }

            $where = [];

            foreach ($condition as $key => $value) {
                $where[] = "`$key` = ?";
                $values[] = $value;
            }

            $setString = implode(", ", $set);
            $whereString = implode(" AND ", $where);

            $query = "UPDATE `$tabel`
                      SET $setString
                      WHERE $whereString";

            $statement = $this->db->prepare($query);
            $statement->execute($values);

            return 1;

        } catch (PDOException $e) {
            return 0;
        }
    }

    // Menjalankan query SQL
    public function sql($sql)
    {
        $query = $this->db->prepare($sql);
        $query->execute();

        return $query->fetchAll();
    }
}
?>
