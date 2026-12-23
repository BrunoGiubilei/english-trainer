<?php

namespace Database\Seeders;

use App\Models\Text;
use Illuminate\Database\Seeder;

class TechTextSeeder extends Seeder
{
    public function run(): void
    {
        $sentences = [
            "I've worked with PHP and Laravel for over ten years.",
            "I've built integrations with Protheus using REST and SOAP webhooks.",
            'I use Python with Streamlit for data tooling and PostgreSQL for storage.',
            "I'm studying event-driven architecture with Kafka and message queues.",
            "On the frontend I've worked with React and TypeScript.",
            "I'm also comfortable with C#, MongoDB and Elasticsearch.",
            "I'm used to working on Linux, with AWS for deployments.",
        ];

        $text = Text::updateOrCreate(
            ['title' => 'Tech talk'],
            ['kind' => 'tech', 'body' => implode(' ', $sentences)]
        );

        $text->sentences()->where('position', '>', count($sentences))->delete();

        foreach ($sentences as $index => $sentence) {
            $text->sentences()->updateOrCreate(
                ['position' => $index + 1],
                ['en' => $sentence]
            );
        }
    }
}
