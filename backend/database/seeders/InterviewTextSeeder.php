<?php

namespace Database\Seeders;

use App\Models\Text;
use Illuminate\Database\Seeder;

class InterviewTextSeeder extends Seeder
{
    public function run(): void
    {
        // Pergunta => [resposta esperada (modelo em inglês), dica em português].
        $questions = [
            'Tell me about yourself.' => [
                "Hi, I'm [your name]. I'm a [role] with [X] years of experience. Most of my work has been with [technologies], and recently I [main project or responsibility]. I'm looking for a role where I can [goal].",
                'Comece com nome e papel, resuma a experiência e feche com o que você busca.',
            ],
            'Why are you interested in this position?' => [
                'In this position I can [what attracts you], and I really like [company/product]. I also want to grow in [area], which is exactly what this role offers.',
                'Conecte a vaga ao seu momento: o que atrai, o que admira na empresa e onde quer crescer.',
            ],
            'What do you know about our company?' => [
                'From what I read, [company] works with [product/market]. I like [something specific], and I think my experience with [skill] could help the team.',
                'Mostre que pesquisou: produto, mercado e um ponto específico que você admira.',
            ],
            'Can you walk me through your most recent project?' => [
                'The project was [what it does], built with [stack]. My main responsibility was [your part]. The hardest part was [challenge], and I solved it by [solution]. As a result, [measurable outcome].',
                'Use contexto → seu papel → desafio → solução → resultado.',
            ],
            'What was the hardest technical problem you solved recently?' => [
                'We had a problem where [symptom]. I started by [investigation], found that [root cause], and fixed it with [action]. After that, [result].',
                'Conte o sintoma, como investigou, a causa raiz e o resultado.',
            ],
            'Why are you leaving your current job?' => [
                "I've learned a lot at my current job, especially [skill]. Now I'm looking for [new challenge], and this position seems like the right next step.",
                'Seja positivo: o que aprendeu e por que busca o próximo passo. Evite criticar a empresa.',
            ],
            'Tell me about a time you disagreed with a teammate. How did you handle it?' => [
                'A teammate and I disagreed about [topic]. I asked to hear his side first, and we compared the trade-offs. In the end we chose [decision], and the feature shipped on time.',
                'Mostre escuta, argumentos técnicos e uma decisão final.',
            ],
            'Describe a situation where you had a very tight deadline.' => [
                'We had [deadline] to deliver [feature]. I listed what was essential, cut [nice-to-have], and focused the team on [priority]. We delivered [what shipped] on time, and later we finished the rest.',
                'Mostre priorização (MVP), comunicação e o que ficou para depois.',
            ],
            'Tell me about a mistake you made and what you learned from it.' => [
                'Once I [mistake]. It affected [impact]. I told the team early, fixed it by [action], and afterward I [prevention]. Since then I always [habit].',
                'Assuma o erro, mostre impacto, correção e o que mudou depois.',
            ],
            'Where do you see yourself in five years?' => [
                "In five years I want to be a strong [senior/tech lead], helping other developers grow and owning bigger systems. I'd also like to keep learning [area].",
                'Mostre ambição realista e alinhamento com a vaga, sem prometer cargos.',
            ],
            'Do you have any questions for us?' => [
                'Yes. How does the team measure success for this role? What are the biggest technical challenges right now? How is the code review and on-call process?',
                'Pergunte sobre time, desafios e como o sucesso é medido.',
            ],
        ];

        $text = Text::updateOrCreate(
            ['title' => 'Interview questions'],
            ['kind' => 'interview', 'source' => 'seed', 'body' => implode(' ', array_keys($questions))]
        );

        $text->sentences()->where('position', '>', count($questions))->delete();

        $position = 1;
        foreach ($questions as $question => [$answer, $tip]) {
            $text->sentences()->updateOrCreate(
                ['position' => $position],
                ['en' => $question, 'answer_en' => $answer, 'tips_pt' => $tip]
            );
            $position++;
        }
    }
}
