// Conversions (film made into bags). Only the list so far: PagedList needs it. The rest of the conversion
// requests move here with the conversion pages.
const ConversionRunService = {
    // query: the filters, sort and page of the list; the answer is {data, total, page, per_page}.
    getPage: function (query, onSuccess, onError) {
        RestClient.get('conversion-runs?' + $.param(query), onSuccess, onError);
    }
};
