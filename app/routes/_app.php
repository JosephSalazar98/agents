<?php


app()->registerMiddleware('auth', function () {
    if (!session()->get('wallet')) {
        response()
            ->withFlash('message', [
                'text' => 'Please connect your wallet to continue.',
                'type' => 'warning'
            ])
            ->redirect('/');
    }
});


app()->view('/', 'index');

app()->get('/twitter', 'TwitterController@index');
app()->get('/twitter/login', 'TwitterController@login');
app()->get('/twitter/callback', 'TwitterController@callback');
app()->post('/twitter/reply', 'TwitterController@reply');

app()->get('/twitter/debug', 'TwitterController@debug');

app()->post('/tylnedria/idea-to-tweet', 'TylnedriaController@fullThoughtToTweet');
app()->post('/tylnedria/reply-to-tweet', 'TylnedriaController@replyToTweet');

app()->get('/api/auth/web3/challenge', 'AuthController@challenge');
app()->post('/api/auth/web3/verify',    'AuthController@verify');
app()->get('/api/auth/session',        'AuthController@sessionInfo');
app()->post('/api/auth/logout',         'AuthController@logout');


app()->get('/dashboard', ['middleware' => 'auth', 'DashboardController@index']);
