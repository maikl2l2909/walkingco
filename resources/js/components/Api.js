import React from 'react';
import axios from 'axios';

const errorMessage = (error) => {
  if (typeof error.response.data !== 'undefined')
    return error.response.data;
  return error.message;
};

const Api = {
  baseUrl: '',
  get: function (url, callback) {
    axios.get(url).then((response) => {
      let data = response.hasOwnProperty('data') ? response.data : {};
      callback(null, data);
    }).catch(function (error) {
      callback(errorMessage(error));
    });
  },
  post: function (url, data, callback) {
    axios.post(url, data).then((response) => {
      let data = response.hasOwnProperty('data') ? response.data : {};
      callback(null, data);
    }).catch(function (error) {
      callback(errorMessage(error));
    });
  },
  put: function (url, data, callback) {
    axios.put(url, data).then((response) => {
      let data = response.hasOwnProperty('data') ? response.data : {};
      callback(null, data);
    }).catch(function (error) {
      callback(errorMessage(error));
    });
  },
  delete: function (url, callback) {
    axios.delete(url).then((response) => {
      let data = response.hasOwnProperty('data') ? response.data : {};
      callback(null, data);
    }).catch(function (error) {
      callback(errorMessage(error));
    });
  },
};

export default Api;