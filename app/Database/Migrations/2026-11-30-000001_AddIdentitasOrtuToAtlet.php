<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddIdentitasOrtuToAtlet extends Migration
{
    public function up()
    {
        $fields = [];

        if (!$this->db->fieldExists('nik', 'atlet')) {
            $fields['nik'] = [
                'type'       => 'VARCHAR',
                'constraint' => '30',
                'null'       => true,
                'after'      => 'nama',
            ];
        }

        if (!$this->db->fieldExists('tempat_lahir', 'atlet')) {
            $fields['tempat_lahir'] = [
                'type'       => 'VARCHAR',
                'constraint' => '100',
                'null'       => true,
                'after'      => 'gender',
            ];
        }

        if (!$this->db->fieldExists('nama_ayah', 'atlet')) {
            $fields['nama_ayah'] = [
                'type'       => 'VARCHAR',
                'constraint' => '150',
                'null'       => true,
                'after'      => 'tanggal_lahir',
            ];
        }

        if (!$this->db->fieldExists('nama_ibu', 'atlet')) {
            $fields['nama_ibu'] = [
                'type'       => 'VARCHAR',
                'constraint' => '150',
                'null'       => true,
                'after'      => 'nama_ayah',
            ];
        }

        if (!empty($fields)) {
            $this->forge->addColumn('atlet', $fields);
        }
    }

    public function down()
    {
        $cols = ['nik', 'tempat_lahir', 'nama_ayah', 'nama_ibu'];
        foreach ($cols as $col) {
            if ($this->db->fieldExists($col, 'atlet')) {
                $this->forge->dropColumn('atlet', $col);
            }
        }
    }
}
