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
            // Everything is entered in the LessonEditor form, including the topic, which is also
            // the lesson's name. So the screen has no title or body box (false = no default boxes).
            'supports'     => false,
            'show_in_rest' => false,
            // Own capabilities, granted only to administrators (Capabilities::grant).
            'capability_type' => ['lesson', 'lessons'],
            'map_meta_cap'    => true,
        ]);

        // Quizzes hold the correct answers, so they are never public or exposed via REST.
        // They are edited inside their lesson, so they have no screen of their own.
        register_post_type('quiz', [
            'labels' => [
                'name'          => __('Quizzes', 'chemlab'),
                'singular_name' => __('Quiz', 'chemlab'),
            ],
            'public'          => false,
            'show_ui'         => false,
            'show_in_rest'    => false,
            'supports'        => ['title'],
            'capability_type' => ['quiz', 'quizzes'],
            'map_meta_cap'    => true,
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
                // Grade and topic are set in the lesson form; material is set automatically.
                'meta_box_cb'       => false,
                'rewrite'           => ['slug' => $name],
            ]);
        }
    }
}
