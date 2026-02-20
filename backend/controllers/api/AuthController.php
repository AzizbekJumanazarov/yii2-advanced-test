<?php
namespace backend\controllers\api;

use yii\rest\Controller;
use yii;
use common\models\User;
use yii\web\BadRequestHttpException;
use yii\web\UnauthorizedHttpException;

class AuthController extends Controller
{
    public $modelClass = 'common\models\User';
    public function verbs()
    {
        return [
            'register' => ['post'],
            'login' => ['post'],
            'logout' => ['post'],
            'profile' => ['get'],
        ];
    }

    public function actionRegister()
    {
        $request = Yii::$app->request->post();

        if(User::find()->where(['email' => $request['email']])->exists()){
            throw new BadRequestHttpException('Email already exists');
        }

        $user = new User();
        $user->username = $request['username'] ?? $request['email'];
        $user->email = $request['email'];
        $user->setPassword($request['password']);
        $user->generateAuthKey();
        $user->status = User::STATUS_ACTIVE;
        $user->save(false);

        return [
            'message' => 'User successfully registered',
            'user' => $user,
        ];
    }

    public function actionLogin()
    {
        $request = Yii::$app->request->post();
        $user = User::findByEmail($request['email']);

        if(!$user || !$user->validatePassword($request['password'])){
            throw new UnauthorizedHttpException('Wrong email or password');
        }
        $token = Yii::$app->security->generateRandomString();
        $user->access_token = $token;
        $user->save(false);
        return [
            'message' => 'User successfully logged in',
            'token' => $token,
        ];
    }
    public function actionProfile()
    {
        $user = Yii::$app->user->identity;
        return $user;
    }

    public function actionLogout()
    {
        $user = Yii::$app->user->identity;
        if($user){
            $user->access_token = null;
            $user->save();
        }
        return ['message' => 'User successfully signed out'];
    }

    public function behaviors()
    {
        $behaviors = parent::behaviors();

        $behaviors['authenticator'] = [
            'class' => yii\filters\auth\HttpBearerAuth::class,
            'except' => ['login', 'register'],
        ];

        return $behaviors;
    }

}