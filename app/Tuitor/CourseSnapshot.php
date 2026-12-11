<?php

namespace App\Tuitor;

/**
 * Read-only loader for the tuitor course snapshot, and the publishing gate.
 *
 * The snapshot is a copy of tuitor's course files, committed here because
 * mary.win can't read the tuitor repository at run time:
 *
 *   {courses_path}/{course_id}/course.json
 *   {courses_path}/{course_id}/notes/NN-{slug}.md
 *   {courses_path}/{course_id}/approvals.json      (absent: nothing approved)
 *
 * A course is published when every one of its items is approved, by the same
 * rule tuitor uses: an item is approved only while its bytes hash to the
 * sha256 recorded for it. Anything else is a draft. Drafts are hidden unless
 * config('tuitor.show_drafts') is on. docs/tuitor-snapshot.md has the details.
 */
class CourseSnapshot
{
    /** A course_id or lesson_id; checked before any path is built from one. */
    public const ID = '/^[a-z][a-z0-9-]*$/D';

    /** A lesson's notes path, relative to its course directory. */
    public const NOTES = '#^notes/[0-9]{2}-[a-z0-9-]+\.md$#D';

    private string $path;

    private bool $showDrafts;

    /** @var array<string, array<string, mixed>>|null */
    private ?array $courses = null;

    public function __construct(?string $path = null, ?bool $showDrafts = null)
    {
        $this->path = rtrim($path ?? (string) config('tuitor.courses_path'), '/');
        $this->showDrafts = $showDrafts ?? (bool) config('tuitor.show_drafts');
    }

    /**
     * Every well-formed course in the snapshot, keyed by course_id and sorted by
     * title, whatever its approval. Each carries `published` and `unapproved`,
     * and its lessons are sorted by position.
     *
     * @return array<string, array<string, mixed>>
     */
    public function all(): array
    {
        if ($this->courses !== null) {
            return $this->courses;
        }

        $courses = [];

        foreach (glob($this->path.'/*/course.json') ?: [] as $file) {
            $dir = dirname($file);
            $course = $this->read($dir);

            if ($course !== null) {
                $courses[$course['course_id']] = $course;
            }
        }

        uasort($courses, fn (array $a, array $b): int => strcasecmp((string) $a['title'], (string) $b['title']));

        return $this->courses = $courses;
    }

    /**
     * The courses a visitor may see: published ones, plus drafts when they are switched on.
     *
     * @return array<string, array<string, mixed>>
     */
    public function visible(): array
    {
        return array_filter($this->all(), fn (array $course): bool => $course['published'] || $this->showDrafts);
    }

    /**
     * One visible course, or null when the id is malformed, unknown, or a hidden draft.
     *
     * @return array<string, mixed>|null
     */
    public function find(string $courseId): ?array
    {
        if (preg_match(self::ID, $courseId) !== 1) {
            return null;
        }

        return $this->visible()[$courseId] ?? null;
    }

    /**
     * One lesson of a course, by lesson_id.
     *
     * @param  array<string, mixed>  $course
     * @return array<string, mixed>|null
     */
    public function lesson(array $course, string $lessonId): ?array
    {
        foreach ($course['lessons'] as $lesson) {
            if ($lesson['lesson_id'] === $lessonId) {
                return $lesson;
            }
        }

        return null;
    }

    /**
     * A lesson's notes as written, or null when it has none on disk.
     *
     * @param  array<string, mixed>  $course
     * @param  array<string, mixed>  $lesson
     */
    public function notes(array $course, array $lesson): ?string
    {
        $notes = $lesson['notes'] ?? null;

        if (! is_string($notes) || preg_match(self::NOTES, $notes) !== 1) {
            return null;
        }

        $file = $this->path.'/'.$course['course_id'].'/'.$notes;

        return is_file($file) ? (string) file_get_contents($file) : null;
    }

    /**
     * course.json from a course directory, checked and given its approval state.
     *
     * @return array<string, mixed>|null
     */
    private function read(string $dir): ?array
    {
        $courseId = basename($dir);

        if (preg_match(self::ID, $courseId) !== 1) {
            return null;
        }

        $course = json_decode((string) file_get_contents($dir.'/course.json'), true);

        if (! is_array($course) || ($course['course_id'] ?? null) !== $courseId || ! is_string($course['title'] ?? null)) {
            return null;
        }

        $lessons = array_values(array_filter(
            is_array($course['lessons'] ?? null) ? $course['lessons'] : [],
            fn ($lesson): bool => is_array($lesson)
                && is_string($lesson['lesson_id'] ?? null)
                && preg_match(self::ID, $lesson['lesson_id']) === 1
                && is_string($lesson['title'] ?? null),
        ));

        usort($lessons, fn (array $a, array $b): int => (int) ($a['position'] ?? 0) <=> (int) ($b['position'] ?? 0));

        $course['lessons'] = array_map(fn (array $lesson): array => $lesson + ['pack' => null, 'goal' => null, 'notes' => null], $lessons);
        $course['tools'] = array_values(array_filter(is_array($course['tools'] ?? null) ? $course['tools'] : [], 'is_array'));
        $course['unapproved'] = $this->unapproved($dir, $course);
        $course['published'] = $course['unapproved'] === [];

        return $course;
    }

    /**
     * Every item of a course that is not approved, with the reason, in item order.
     * The items are course.json, each lesson's notes file and each lesson's pack.
     *
     * A pack's bytes are not in the snapshot, so a pack item needs a recorded
     * approval but its hash can't be checked here; tuitor checks it before it
     * publishes.
     *
     * @param  array<string, mixed>  $course
     * @return list<array{item: string, reason: string}>
     */
    private function unapproved(string $dir, array $course): array
    {
        $items = ['course.json' => $dir.'/course.json'];
        $unapproved = [];

        foreach ($course['lessons'] as $lesson) {
            $notes = $lesson['notes'];

            if (is_string($notes) && preg_match(self::NOTES, $notes) === 1) {
                $items[$notes] = $dir.'/'.$notes;
            } elseif ($notes !== null) {
                $unapproved[] = ['item' => (string) json_encode($notes), 'reason' => 'notes path is not notes/NN-slug.md'];
            }

            $pack = $lesson['pack'];

            if (is_array($pack) && is_string($pack['pack_id'] ?? null) && is_int($pack['version'] ?? null)) {
                $items['pack:'.$pack['pack_id'].'@'.$pack['version']] = null;
            } elseif ($pack !== null) {
                $unapproved[] = ['item' => 'pack of '.$lesson['lesson_id'], 'reason' => 'pack is not {pack_id, version}'];
            }
        }

        $approved = $this->approvals($dir, $course['course_id']);

        foreach ($items as $item => $file) {
            $sha256 = $approved[$item] ?? null;

            if ($sha256 === null) {
                $unapproved[] = ['item' => $item, 'reason' => 'not approved'];
            } elseif ($file !== null && (! is_file($file) || hash_file('sha256', $file) !== $sha256)) {
                $unapproved[] = ['item' => $item, 'reason' => 'changed since approval'];
            }
        }

        usort($unapproved, fn (array $a, array $b): int => strcmp($a['item'], $b['item']));

        return $unapproved;
    }

    /**
     * approvals.json as item => sha256. Missing, malformed or for another course: none.
     *
     * @return array<string, string>
     */
    private function approvals(string $dir, string $courseId): array
    {
        $file = $dir.'/approvals.json';
        $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;

        if (! is_array($data) || ($data['course_id'] ?? null) !== $courseId || ! is_array($data['approvals'] ?? null)) {
            return [];
        }

        $approved = [];

        foreach ($data['approvals'] as $entry) {
            if (is_array($entry)
                && is_string($entry['item'] ?? null)
                && is_string($entry['sha256'] ?? null)
                && preg_match('/^[0-9a-f]{64}$/D', $entry['sha256']) === 1
                && trim((string) ($entry['approved_by'] ?? '')) !== '') {
                $approved[$entry['item']] = $entry['sha256'];
            }
        }

        return $approved;
    }
}
