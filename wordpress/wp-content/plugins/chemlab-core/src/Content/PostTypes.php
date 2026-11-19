<?php

declare(strict_types=1);

namespace ChemLab\Content;

/**
 * Registers the `lesson` and `quiz` post types and the lesson taxonomies.
 * Data model: PLAN.md section 4.
 */
final class PostTypes
{
    public static function register(): void
    {
        register_post_type('lesson', [
            'labels' => [
                'name'          => __('Lessons', 'chemlab'),
                'singular_name' => __('Lesson', 'chemlab'),
                'add_new_item'  => __('Add new lesson', 'chemlab'),
                'edit_item'     => __('Edit lesson', 'chemlab'),
            ],
            'public'       => true,
            'has_archive'  => 'experiments',
            'rewrite'      => ['slug' => 'experiments', 'with_front' => false],
            'menu_icon'    => 'dashicons-beaker',
            'supports'     => ['title', 'editor', 'thumbnail', 'custom-fields'],
            'show_in_rest' => true,
        ]);

        // Quizzes hold the correct answers, so they are never public or exposed via REST.
        register_post_type('quiz', [
            'labels' => [
                'name'          => __('Quizzes', 'chemlab'),
                'singular_name' => __('Quiz', 'chemlab'),
            ],
            'public'       => false,
            'show_ui'      => true,
            'show_in_menu' => 'edit.php?post_type=lesson',
            'show_in_rest' => false,
            'supports'     => ['title'],
        ]);

        $taxonomies = [
            'grade'    => [__('Grades', 'chemlab'), __('Grade', 'chemlab')],
            'topic'    => [__('Topics', 'chemlab'), __('Topic', 'chemlab')],
            'material' => [__('Materials', 'chemlab'), __('Material', 'chemlab')],
        ];

        foreach ($taxonomies as $name => [$plural, $singular]) {
            register_taxonomy($name, 'lesson', [
                'labels'            => ['name' => $plural, 'singular_name' => $singular],
                'public'            => true,
                'hierarchical'      => false,
                'show_admin_column' => true,
                'show_in_rest'      => true,
                'rewrite'           => ['slug' => $name],
            ]);
        }
    }
}
