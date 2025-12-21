<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class FileController extends Controller
{
    public static $default = 'default.jpg';

    public static $diskName = 'qnect';

    public static $systemTypes = [
        'profiles' => ['png', 'jpg', 'jpeg', 'gif'],
    ];

    private static function isValidType(string $type)
    {
        return array_key_exists($type, self::$systemTypes);
    }

    private static function defaultAsset(string $type)
    {
        return asset($type.'/'.self::$default);
    }

    private static function getFileName(string $type, int $id)
    {

        $fileName = null;
        switch ($type) {
            case 'profiles':
                $fileName = User::find($id)->profile_picture;
                break;
            case 'post':
                // other models
                break;
        }

        return $fileName;
    }

    public static function get(string $type, int $userId)
    {

        if (! self::isValidType($type)) {
            return self::defaultAsset($type);
        }

        $fileName = self::getFileName($type, $userId);
        if ($fileName) {
            return asset($type.'/'.$fileName);
        }

        return self::defaultAsset($type);
    }

    public function upload(Request $request)
    {
        $file = $request->file('file');
        $type = $request->type;
        $id = $request->id;
        $extension = $file->getClientOriginalExtension();

        if (! self::isValidType($type) || ! in_array($extension, self::$systemTypes[$type])) {
            return back()->withErrors(['file' => 'Invalid file type.']);
        }

        $fileName = $file->hashName();

        $request->file->storeAs($type, $fileName, self::$diskName);

        switch ($type) {
            case 'profile':
                $user = User::find($id);
                if ($user) {
                    $user->profile_picture = $fileName;
                    $user->save();
                }
                break;
        }

        return redirect()->back()->with('status', 'file-uploaded');
    }
}
