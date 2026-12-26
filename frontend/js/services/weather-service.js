// The weather at the factory. The browser asks our own backend, and the backend asks Open-Meteo. Like every service
// it knows the URL, not the page: how long an answer is kept is the dashboard's decision.
const WeatherService = {
    // The answer: location, current, next_hours, thunderstorm_expected. A 503 means Open-Meteo could not be reached.
    getCurrent: function (onSuccess, onError) {
        RestClient.get('weather', onSuccess, onError);
    }
};
