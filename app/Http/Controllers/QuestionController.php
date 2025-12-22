<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Traits\ParsesSearchQueries;
use App\Models\Question;
use App\Repositories\QuestionRepository;
use App\Repositories\TagRepository;
use App\Repositories\BadgeRepository;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class QuestionController extends Controller
{
    use ParsesSearchQueries;

    protected QuestionRepository $questionRepository;
    protected TagRepository $tagRepository;
    protected BadgeRepository $badgeRepository;

    public function __construct(
        QuestionRepository $questionRepository,
        TagRepository $tagRepository,
        BadgeRepository $badgeRepository
    ) {
        $this->questionRepository = $questionRepository;
        $this->tagRepository = $tagRepository;
        $this->badgeRepository = $badgeRepository;
    }

    public function index(Request $request)
    {
        try {
            $perPage = $request->query('limit', 20);
            if (Auth::check()) {
                $questions = $this->questionRepository->getPersonalizedFeed($perPage, ['term' => '', 'tags' => [], 'filters' => []]);
            } else {
                return redirect()->route('questions.popular');
            }
            $tags = $this->tagRepository->getAllOrdered();
            if ($request->wantsJson()) {
                return $this->sendResponse($questions, 'Questions retrieved successfully.');
            }

            return view('questions.index', [
                'questions' => $questions,
                'availableTags' => $tags,
            ]);
        } catch (Exception $e) {
            Log::error('Error fetching questions: '.$e->getMessage());
            if ($request->wantsJson()) {
                return $this->sendError('Unable to load questions at this time.', [], 500);
            }

            return view('questions.index', [
                'questions' => new \Illuminate\Pagination\LengthAwarePaginator([], 0, $request->query('limit', 20)),
                'availableTags' => collect(),
            ])->withErrors('Unable to load questions at this time.');
        }
    }

    public function popular(Request $request)
    {
        try {
            $perPage = $request->query('limit', 20);
            $sort = $request->query('sort', 'votes');

            $rawQuery = $request->query('q') ?? $request->query('search', '');
            $searchData = $this->parseSearchQuery($rawQuery);

            $questions = $this->questionRepository->getFeed($perPage, $sort, $searchData);

            $tags = $this->tagRepository->getAllOrdered();

            if ($request->wantsJson()) {
                return $this->sendResponse($questions, 'Questions retrieved successfully.');
            }

            if ($request->ajax()) {
                return view('questions.partials.list', ['questions' => $questions]);
            }

            return view('popular.index', [
                'questions' => $questions,
                'sort' => $sort,
                'availableTags' => $tags,
            ]);

        } catch (Exception $e) {
            Log::error('Error fetching popular questions: '.$e->getMessage());
            if ($request->wantsJson()) {
                return $this->sendError('Unable to load questions at this time.', [], 500);
            }

            return view('popular.index', [
                'questions' => new \Illuminate\Pagination\LengthAwarePaginator([], 0, $request->query('limit', 20)),
                'sort' => 'votes',
                'availableTags' => collect(),
            ])->withErrors('Unable to load questions at this time.');
        }
    }

    public function show(Request $request, $id)
    {
        try {
            $question = $this->questionRepository->findByIdWithDetails($id);

            if (! $question) {
                if ($request->wantsJson()) {
                    return $this->sendError('Question not found.', [], 404);
                }
                abort(404);
            }

            $tags = $this->tagRepository->getAllOrdered();

            if ($request->wantsJson()) {
                return $this->sendResponse($question, 'Question retrieved successfully.');
            }

            return view('questions.show', [
                'question' => $question,
                'answers' => $question->answers,
                'availableTags' => $tags,
            ]);

        } catch (Exception $e) {
            Log::error("Error fetching question {$id}: ".$e->getMessage());
            if ($request->wantsJson()) {
                return $this->sendError('Error fetching question.', [], 500);
            }
            abort(404);
        }
    }

    public function store(Request $request)
    {
        $this->authorize('create', Question::class);

        $request->validate([
            'title' => 'required|string|max:255',
            'content_body' => 'required|string',
        ]);

        try {
            $question = $this->questionRepository->create($request->only('title', 'content_body', 'tags'));

            try {
                $this->badgeRepository->checkAndAwardBadges(Auth::user());
            } catch (\Exception $e) {
                Log::warning('Badge check failed after question creation: ' . $e->getMessage());
            }

            if ($request->wantsJson()) {
                return $this->sendResponse($question, 'Your question has been posted!');
            }

            return redirect()
                ->route('questions.show', $question->id)
                ->with('success', 'Your question has been posted!');
        } catch (Exception $e) {
            Log::error('Error creating question: '.$e->getMessage());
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
            'title' => 'sometimes|required|string|max:255',
            'content_body' => 'sometimes|required|string',
            'tags' => 'sometimes|required|string',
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
                ->with('success', 'Question updated successfully!');
        } catch (Exception $e) {
            Log::error("Error updating question {$question->id}: ".$e->getMessage());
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

            if (! $question) {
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

            return redirect()->route('home')
                ->with('success', 'Question deleted.');
        } catch (Exception $e) {
            Log::error("Error deleting question {$id}: ".$e->getMessage());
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
                    'isFollowing' => $newFollowingState,
                ]);
            }

            return back()->with('success', $message);
        } catch (Exception $e) {
            Log::error("Error toggling follow for question {$question->id}: ".$e->getMessage());

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to update follow status.',
                ], 500);
            }

            return back()->withErrors('Failed to update follow status.');
        }
    }
}
