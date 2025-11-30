<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Question;
use App\Repositories\QuestionRepository;
use Illuminate\Support\Facades\Log;
use Exception;

class QuestionController extends Controller
{
    protected QuestionRepository $questionRepository;

    public function __construct(QuestionRepository $questionRepository)
    {
        $this->questionRepository = $questionRepository;
    }

    public function index(Request $request)
    {
        try {
            // Default values
            $defaultSort = 'votes';
            $defaultFilterSolved = 1;
            $defaultFilterUnsolved = 1;

            // Redirect if no sort/filter is set
            if (!$request->hasAny(['sort', 'filter_solved', 'filter_unsolved'])) {
                return redirect()->to("/questions?sort={$defaultSort}&filter_solved={$defaultFilterSolved}&filter_unsolved={$defaultFilterUnsolved}");
            }

            $perPage = $request->query('limit', 20);
            $sort = $request->query('sort', 'votes');
            $tag = strtolower($request->query('tag'));
            $search = $request->query('search');
            $filterSolved = $request->query('filter_solved');
            $filterUnsolved = $request->query('filter_unsolved');

            if ($tag) {
                $tagExists = \App\Models\Tag::where('name', $tag)->exists();
                if (!$tagExists) {
                    $message = "Tag '{$tag}' does not exist.";
                    if ($request->ajax()) {
                        return response()->json([
                            'success' => false,
                            'message' => $message,
                        ], 422);
                    }
                    return redirect()->route('questions.list')
                        ->withInput($request->query())
                        ->withErrors(['tag' => $message]);
                }
            }

            $questions = $this->questionRepository->getFeed($perPage, $sort, $tag, $search, $filterSolved, $filterUnsolved);

            if ($request->ajax()) {
                return view('partials.questions_list', compact('questions'))->render();
            }

            if ($request->wantsJson()) {
                return $this->sendResponse($questions, 'Questions retrieved successfully.');
            }

            return view('questions.index', compact('questions', 'sort', 'tag', 'search', 'filterSolved', 'filterUnsolved'));
        } catch (Exception $e) {
            Log::error("Error fetching questions: " . $e->getMessage());
            if ($request->wantsJson()) {
                return $this->sendError('Unable to load questions at this time.', [], 500);
            }
            return view('questions.index', [
                'questions' => new \Illuminate\Pagination\LengthAwarePaginator([], 0, $request->query('limit', 20)),
                'sort' => $sort,
                'tag' => $tag,
                'search' => $search
            ])->withErrors('Unable to load questions at this time.');
        }
    }

    public function show(Request $request, $id)
    {
        try {
            $question = $this->questionRepository->findByIdWithDetails($id);

            if (!$question) {
                if ($request->wantsJson()) {
                    return $this->sendError('Question not found.', [], 404);
                }
                abort(404);
            }

            if ($request->wantsJson()) {
                return $this->sendResponse($question, 'Question retrieved successfully.');
            }

            return view('questions.show', compact('question'));
        } catch (Exception $e) {
            Log::error("Error fetching question {$id}: " . $e->getMessage());
            if ($request->wantsJson()) {
                return $this->sendError('Error fetching question.', [], 500);
            }
            abort(404);
        }
    }

    public function store(Request $request)
    {
        $request->validate([
            'title'        => 'required|string|max:255',
            'content_body' => 'required|string',
        ]);

        try {
            $question = $this->questionRepository->create($request->only('title', 'content_body'));

            if ($request->wantsJson()) {
                return $this->sendResponse($question, 'Your question has been posted!');
            }

            return redirect()
                ->route('questions.show', $question->id)
                ->with('success', 'Your question has been posted!');
        } catch (Exception $e) {
            Log::error("Error creating question: " . $e->getMessage());
            if ($request->wantsJson()) {
                return $this->sendError('An error occurred while posting your question.', [], 500);
            }
            return back()->withInput()->withErrors('An error occurred while posting your question.');
        }
    }

    public function update(Request $request, Question $question)
    {
        $this->authorize('update', $question);

        $request->validate([
            'title'        => 'sometimes|required|string|max:255',
            'content_body' => 'sometimes|required|string',
        ]);

        try {
            $this->questionRepository->update($question, $request->only('title', 'content_body'));

            if ($request->wantsJson()) {
                return $this->sendResponse([
                    'title' => $question->title,
                    'body' => $question->content->content_body,
                ], 'Question successfully updated!');
            }

            return redirect()
                ->route('questions.show', $question->id)
                ->with('success', 'Question successfully updated!');
        } catch (Exception $e) {
            Log::error("Error updating question {$question->id}: " . $e->getMessage());
            if ($request->wantsJson()) {
                return $this->sendError('Update failed.', [], 500);
            }
            return back()->withErrors('An error occurred while updating the question.');
        }
    }

    public function destroy(Request $request, $id)
    {
        try {
            $question = $this->questionRepository->find($id);

            if (!$question) {
                if ($request->wantsJson()) {
                    return $this->sendError('Question not found.', [], 404);
                }
                abort(404);
            }

            $this->authorize('delete', $question);

            $this->questionRepository->delete($question);

            if ($request->wantsJson()) {
                return $this->sendResponse([], 'Question deleted.');
            }

            return redirect()->route('questions.list')
                            ->with('success', 'Question deleted.');
        } catch (Exception $e) {
            Log::error("Error deleting question {$id}: " . $e->getMessage());
            if ($request->wantsJson()) {
                return $this->sendError('Unable to delete question.', [], 500);
            }
            return back()->withErrors('Unable to delete question.');
        }
    }
}