<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Question;
use App\Models\Tag;
use App\Repositories\QuestionRepository;
use App\Services\SearchService;
use Illuminate\Support\Facades\Log;
use Exception;

class QuestionController extends Controller
{
    protected QuestionRepository $questionRepository;
    protected SearchService $searchService;

    public function __construct(QuestionRepository $questionRepository, SearchService $searchService) 
    {
        $this->questionRepository = $questionRepository;
        $this->searchService = $searchService;
    }

    public function index(Request $request)
    {
        try {
            $perPage = $request->query('limit', 20);
            $sort = $request->query('sort', 'votes');
            
            $rawQuery = $request->query('q') ?? $request->query('search', '');
            $searchData = $this->searchService->parse($rawQuery);
            $questions = $this->questionRepository->getFeed($perPage, $sort, $searchData);
            $tags = Tag::orderBy('name')->get();

            if ($request->ajax()) {
                return view('partials.questions_list', compact('questions'))->render();
            }

            if ($request->wantsJson()) {
                return $this->sendResponse($questions, 'Questions retrieved successfully.');
            }

            return view('questions.index', [
                'questions' => $questions,
                'sort' => $sort,
                'search' => $rawQuery, 
                'availableTags' => $tags,
                'parsedData' => $searchData 
            ]);

        } catch (Exception $e) {
            Log::error("Error fetching questions: " . $e->getMessage());
            if ($request->wantsJson()) {
                return $this->sendError('Unable to load questions at this time.', [], 500);
            }
            return view('questions.index', [
                'questions' => new \Illuminate\Pagination\LengthAwarePaginator([], 0, $request->query('limit', 20)),
                'sort' => $sort,
                'search' => $request->query('search'),
                'parsedData' => []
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

            $question->load([
                'answers.content.author',
                'answers.votes',
                'answers.comments.content.author',
                'answers.comments.votes'
            ]);

            $answers = $question->answers->sortByDesc(function ($answer) {
                return $answer->votes->where('value', '+1')->count() - 
                       $answer->votes->where('value', '-1')->count();
            });

            $tags = Tag::orderBy('name')->get();

            if ($request->wantsJson()) {
                return $this->sendResponse($question, 'Question retrieved successfully.');
            }

            return view('questions.show', [
                'question' => $question,
                'answers'  => $answers,
                'availableTags' => $tags
            ]);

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
            'tags'         => 'required|string',
        ]);

        try {
            $question = $this->questionRepository->create($request->only('title', 'content_body', 'tags'));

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
            'tags'         => 'sometimes|required|string', 
        ]);

        try {
            $this->questionRepository->update($question, $request->only('title', 'content_body', 'tags'));

            if ($request->wantsJson()) {
                return $this->sendResponse([
                    'title' => $question->title,
                    'body' => $question->content->content_body,
                    'tags' => $question->tags->pluck('name')->toArray(),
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

    public function toggleFollow(Request $request, Question $question)
    {
        $user = auth()->user();
        
        try {
            $isFollowing = $user->isFollowingQuestion($question->id);
            
            if ($isFollowing) {
                $user->followedQuestions()->detach($question->id);
                $message = 'You have unfollowed this question.';
                $newFollowingState = false;
            } else {
                $user->followedQuestions()->attach($question->id);
                $message = 'You are now following this question. You will be notified when new answers are posted.';
                $newFollowingState = true;
            }
            
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'isFollowing' => $newFollowingState
                ]);
            }
            
            return back()->with('success', $message);
        } catch (Exception $e) {
            Log::error("Error toggling follow for question {$question->id}: " . $e->getMessage());
            
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to update follow status.'
                ], 500);
            }
            
            return back()->withErrors('Failed to update follow status.');
        }
    }
}