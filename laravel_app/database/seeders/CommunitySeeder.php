<?php

namespace Database\Seeders;

use App\Models\CommunityCategory;
use App\Models\CommunityThread;
use Illuminate\Database\Seeder;

class CommunitySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Announcements',
                'slug' => 'announcements',
                'description' => 'Official course updates, community news, and important reminders from your mentor.',
                'display_order' => 1,
                'admin_only_posting' => true,
            ],
            [
                'name' => 'Introduce Yourself',
                'slug' => 'introduce-yourself',
                'description' => 'Meet fellow vibe coders and tell the community what you hope to build.',
                'display_order' => 2,
                'admin_only_posting' => false,
            ],
            [
                'name' => 'Help & Questions',
                'slug' => 'help-and-questions',
                'description' => 'Get unstuck with Codex, Laravel, deployment, prompting, and your course project.',
                'display_order' => 3,
                'admin_only_posting' => false,
            ],
            [
                'name' => 'Show Your Build',
                'slug' => 'show-your-build',
                'description' => 'Share milestones, live links, screenshots, and wins from your building journey.',
                'display_order' => 4,
                'admin_only_posting' => false,
            ],
            [
                'name' => 'Resources & Tips',
                'slug' => 'resources-and-tips',
                'description' => 'Useful prompts, tools, references, and practical workflows discovered by the community.',
                'display_order' => 5,
                'admin_only_posting' => false,
            ],
        ];

        foreach ($categories as $category) {
            CommunityCategory::query()->updateOrCreate(
                ['slug' => $category['slug']],
                [...$category, 'is_active' => true],
            );
        }

        $threads = [
            [
                'category' => 'announcements',
                'title' => 'Welcome to the CreativeQuad Community',
                'slug' => 'welcome-to-the-creativequad-community',
                'body' => <<<'MD'
Welcome to our private space for CreativeQuad students.

This community is here to help you **keep building, ask better questions, and learn alongside other vibe coders**.

## A few community guidelines

- Be kind, specific, and constructive.
- Search before starting a duplicate question.
- Never share passwords, API keys, private customer data, or payment details.
- When asking for help, include the lesson, expected result, actual result, and the exact error.
- Celebrate progress. Small wins count.

Your mentor and fellow students can reply to discussions. If a reply fixes your problem, mark it as the accepted solution so the next student can find it faster.
MD,
            ],
            [
                'category' => 'introduce-yourself',
                'title' => 'Introduce Yourself 👋',
                'slug' => 'introduce-yourself',
                'body' => <<<'MD'
Tell us a little about yourself and meet the people building beside you.

You can share:

- Your name or preferred username
- Where you are in your vibe coding journey
- The kind of app you want to build
- Your biggest goal for the course
- One tool or topic you are excited to learn

Click **Start a discussion**, choose **Introduce Yourself**, and create your own introduction thread.
MD,
            ],
            [
                'category' => 'help-and-questions',
                'title' => 'How to Ask a Great Technical Question',
                'slug' => 'how-to-ask-a-great-technical-question',
                'body' => <<<'MD'
A clear question gets a useful answer much faster.

Before posting, include:

1. **What you are trying to do**
2. **Which course lesson or workflow you are following**
3. **What you expected to happen**
4. **What actually happened**
5. **The exact error message**, inside a code block
6. **What you already tried**
7. A screenshot with sensitive information hidden

Use fenced code blocks for commands and errors:

```text
Paste the exact error here.
```

Never post passwords, SSH credentials, `.env` contents, API keys, or private client data.
MD,
            ],
            [
                'category' => 'show-your-build',
                'title' => 'Share What You’re Building',
                'slug' => 'share-what-you-are-building',
                'body' => <<<'MD'
Show the community what you are working on.

Share a screenshot or live link, explain the problem your app solves, and tell us which part you are building next. Your project does not need to be finished. Work in progress is welcome here.
MD,
            ],
            [
                'category' => 'resources-and-tips',
                'title' => 'Share Your Favorite Prompts, Tools, and Workflow Tips',
                'slug' => 'share-your-favorite-prompts-tools-and-workflow-tips',
                'body' => <<<'MD'
Found a prompt, tool, reference, or workflow that made your build easier?

Share what it does, when to use it, and one practical example. Please add context instead of dropping a link by itself so everyone understands why the resource is useful.
MD,
            ],
        ];

        foreach ($threads as $thread) {
            $category = CommunityCategory::query()->where('slug', $thread['category'])->firstOrFail();

            CommunityThread::query()->updateOrCreate(
                ['slug' => $thread['slug']],
                [
                    'category_id' => $category->id,
                    'user_id' => null,
                    'author_name' => 'CreativeQuad Mentor',
                    'is_admin' => true,
                    'title' => $thread['title'],
                    'body' => $thread['body'],
                    'is_pinned' => true,
                    'is_locked' => false,
                    'last_activity_at' => now(),
                ],
            );
        }
    }
}
