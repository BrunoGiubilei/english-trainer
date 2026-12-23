<?php

namespace Database\Seeders;

use App\Models\Word;
use Illuminate\Database\Seeder;

class WordSeeder extends Seeder
{
    public function run(): void
    {
        $words = [
            ['term' => 'PHP', 'translation_pt' => 'linguagem de script para servidor', 'tech_tag' => 'language', 'phonetic' => 'pee-aitch-pee'],
            ['term' => 'Laravel', 'translation_pt' => 'framework PHP', 'tech_tag' => 'framework', 'phonetic' => 'LAH-rah-vel'],
            ['term' => 'Protheus', 'translation_pt' => 'ERP da TOTVS', 'tech_tag' => 'erp', 'phonetic' => 'pro-TEH-oos'],
            ['term' => 'Java', 'translation_pt' => 'linguagem orientada a objetos', 'tech_tag' => 'language', 'phonetic' => 'JAH-vah'],
            ['term' => 'Python', 'translation_pt' => 'linguagem de script', 'tech_tag' => 'language', 'phonetic' => 'PY-thon'],
            ['term' => 'Streamlit', 'translation_pt' => 'framework de dados em Python', 'tech_tag' => 'framework', 'phonetic' => 'STREAM-lit'],
            ['term' => 'PostgreSQL', 'translation_pt' => 'banco de dados relacional', 'tech_tag' => 'database', 'phonetic' => 'post-gres-kyoo-el'],
            ['term' => 'Kafka', 'translation_pt' => 'plataforma de streaming de eventos', 'tech_tag' => 'messaging', 'phonetic' => 'KAHF-kah'],
            ['term' => 'React', 'translation_pt' => 'biblioteca de UI em JavaScript', 'tech_tag' => 'frontend', 'phonetic' => 'ree-AKT'],
            ['term' => 'TypeScript', 'translation_pt' => 'JavaScript com tipos', 'tech_tag' => 'language', 'phonetic' => 'TYPE-script'],
            ['term' => 'C#', 'translation_pt' => 'C sharp, linguagem da Microsoft', 'tech_tag' => 'language', 'phonetic' => 'see sharp'],
            ['term' => 'MongoDB', 'translation_pt' => 'banco NoSQL orientado a documentos', 'tech_tag' => 'database', 'phonetic' => 'MON-go-dee-bee'],
            ['term' => 'Elasticsearch', 'translation_pt' => 'motor de busca e analytics', 'tech_tag' => 'search', 'phonetic' => 'ee-LAS-tik-search'],
            ['term' => 'AWS', 'translation_pt' => 'Amazon Web Services (nuvem)', 'tech_tag' => 'cloud', 'phonetic' => 'ay-double-you-ess'],
            ['term' => 'Linux', 'translation_pt' => 'sistema operacional', 'tech_tag' => 'os', 'phonetic' => 'LIN-ux'],
            ['term' => 'webhook', 'translation_pt' => 'callback HTTP disparado por evento', 'tech_tag' => 'concept', 'phonetic' => 'WEB-hook'],
            ['term' => 'queue', 'translation_pt' => 'fila de mensagens', 'tech_tag' => 'concept', 'phonetic' => 'kyoo'],
        ];

        foreach ($words as $word) {
            Word::updateOrCreate(['term' => $word['term']], $word);
        }
    }
}
