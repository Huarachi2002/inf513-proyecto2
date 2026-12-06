declare module 'core/ajax' {
    interface Call<TArgs, TResult> {
        methodname: string;
        args: TArgs;
        fail?: (error: unknown) => void;
        done?: (result: TResult) => void;
    }
    const Ajax: {
        call<TArgs, TResult>(calls: Call<TArgs, TResult>[], async?: boolean, loginRequired?: boolean): Promise<TResult>[];
    };
    export default Ajax;
}
