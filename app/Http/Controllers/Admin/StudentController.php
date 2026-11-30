<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Enrollments\EnrollStudentInCourse;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAdminEnrollmentRequest;
use App\Http\Requests\UpdateStudentRequest;
use App\Models\Course;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StudentController extends Controller
{
    /**
     * Shell of the students table; the rows and filter options load from the panel API
     * (`panel.v1.enrollments.index`, `panel.v1.options.courses`, `panel.v1.options.levels`).
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('admin/students/index', [
            'filters' => [
                'course_id' => $request->query('course_id'),
                'level_id' => $request->query('level_id'),
                'status' => $request->query('status'),
                'search' => $request->query('search'),
            ],
            'canDeleteStudents' => $user !== null && ($user->isAdmin() || $user->isOwner()),
        ]);
    }

    /**
     * Form to enroll an existing student in a course.
     */
    public function enroll(Request $request): Response
    {
        $companyId = $request->user()?->company_id;

        $courses = Course::query()
            ->when($companyId !== null, fn ($q) => $q->where('company_id', $companyId))
            ->with('level:id,name')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Course $c): array => [
                'id' => $c->id,
                'label' => $c->level?->name ?? ('Curso #'.$c->id),
            ])
            ->values()
            ->all();

        $students = Student::query()
            ->orderBy('name')
            ->limit(500)
            ->get(['id', 'name', 'email'])
            ->map(fn (Student $s): array => [
                'id' => $s->id,
                'label' => $s->name.($s->email ? ' · '.$s->email : ''),
            ])
            ->values()
            ->all();

        return Inertia::render('admin/students/enroll', [
            'courses' => $courses,
            'students' => $students,
        ]);
    }

    /**
     * Store a new enrollment for an existing student.
     */
    public function storeEnrollment(StoreAdminEnrollmentRequest $request, EnrollStudentInCourse $enrollStudentInCourse): RedirectResponse
    {
        $data = $request->validated();

        $enrollStudentInCourse->execute((int) $data['student_id'], (int) $data['course_id']);

        return redirect()->route('admin.students.index');
    }

    /**
     * Shell of the student profile; the data loads from `panel.v1.students.show`.
     */
    public function show(Request $request, Student $student): Response
    {
        $user = $request->user();

        return Inertia::render('admin/students/show', [
            'studentId' => $student->id,
            'canUpdateEmail' => $user !== null && $user->can('updateEmail', $student),
        ]);
    }

    /**
     * Update student profile fields. Email is restricted to owners and admins.
     */
    public function update(UpdateStudentRequest $request, Student $student): RedirectResponse
    {
        $student->update($request->studentAttributes());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Datos del alumno actualizados.',
        ]);

        return redirect()->route('admin.students.show', $student);
    }

    /**
     * Soft-delete a student. Restricted to owners and admins.
     */
    public function destroy(Request $request, Student $student): RedirectResponse
    {
        $request->user()?->can('delete', $student) || abort(403);

        $student->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Alumno eliminado.',
        ]);

        return redirect()->route('admin.students.index');
    }
}
